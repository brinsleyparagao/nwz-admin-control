<?php
namespace NIBWOZ\AdminControl\Modules;
use NIBWOZ\AdminControl\Core;
if (!defined('ABSPATH')) { exit; }

/** Security rules for WordPress uploads. */
final class UploadGuard {
    /** Paths and hashes of the SVGs sanitized in this request, for the WordPress MIME check. */
    private static array $sanitized_svg_files = [];
    public const GROUPS = [
        'images'=>['jpg','jpeg','png','webp','avif','gif','bmp','tif','tiff','ico','svg'],
        'documents'=>['pdf','txt','rtf','doc','docx','odt'],
        'spreadsheets'=>['csv','xls','xlsx','ods'],
        'presentations'=>['ppt','pptx','odp'],
        'audio'=>['mp3','wav','ogg','oga','m4a','flac'],
        'video'=>['mp4','webm','mov','avi','mkv','m4v'],
        'archives'=>['zip','rar','7z','tar','gz'],
        'fonts'=>['ttf','otf','woff','woff2'],
    ];
    /** @return array<string,string> Group key => translated label. */
    public static function group_labels(): array {
        return [
            'images' => __('Images', 'nibwoz-admin-control'),
            'documents' => __('Documents', 'nibwoz-admin-control'),
            'spreadsheets' => __('Spreadsheets', 'nibwoz-admin-control'),
            'presentations' => __('Presentations', 'nibwoz-admin-control'),
            'audio' => __('Audio', 'nibwoz-admin-control'),
            'video' => __('Video', 'nibwoz-admin-control'),
            'archives' => __('Archives', 'nibwoz-admin-control'),
            'fonts' => __('Fonts', 'nibwoz-admin-control'),
        ];
    }

    public static function boot(): void {
        add_filter('upload_mimes',[self::class,'filter_upload_mimes'],9999);
        add_filter('wp_check_filetype_and_ext',[self::class,'filter_filetype_and_ext'],9999,5);
        add_filter('upload_size_limit',[self::class,'upload_size_limit'],9999);
        add_filter('plupload_default_settings',[self::class,'plupload_settings'],9999);
        add_action('admin_footer',[self::class,'uploader_messages'],1);
        add_filter('wp_handle_upload_prefilter',[self::class,'prefilter'],9999);
        add_filter('wp_handle_sideload_prefilter',[self::class,'prefilter'],9999);
        add_filter('wp_die_handler',[self::class,'package_error_handler'],9999);
        add_action('post-upload-ui',[self::class,'upload_ui_note']);
    }

    /** Customizes only the ZIP integrity failure in the official installer. */
    public static function package_error_handler( $handler ) {
        $action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects the error page; WordPress verifies the upload nonce.
        $field = 'upload-plugin' === $action ? 'pluginzip' : ( 'upload-theme' === $action ? 'themezip' : null );
        if ( null === $field || ! self::is_core_package_upload( $_FILES[ $field ] ?? null ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only comparison with the request WordPress is processing.
            return $handler;
        }

        return static function ( $message, $title = '', $args = [] ) use ( $handler, $action ) {
            $prefix = __( 'Incompatible Archive.' ) . '<br />'; // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- Matches the WordPress core message, so it must use the core text domain.
            if ( ! is_string( $message ) || ! str_starts_with( $message, $prefix ) ) {
                return call_user_func( $handler, $message, $title, $args );
            }

            $url = 'upload-plugin' === $action ? self_admin_url( 'plugin-install.php' ) : self_admin_url( 'theme-install.php' );
            $label = 'upload-plugin' === $action ? __( 'Back to plugin upload', 'nibwoz-admin-control' ) : __( 'Back to theme upload', 'nibwoz-admin-control' );
            $content = '<h1>' . esc_html__( 'We could not open this file.', 'nibwoz-admin-control' ) . '</h1>';
            $content .= '<p>' . esc_html__( 'WordPress checked the package and did not recognize it as a valid ZIP file. It may be incomplete or corrupted.', 'nibwoz-admin-control' ) . '</p>';
            $content .= '<p><a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></p>';

            return call_user_func( $handler, $content, __( 'Invalid ZIP file', 'nibwoz-admin-control' ), $args );
        };
    }

    public static function settings(): array {
        $stored=get_option(Core::option_name('upload_guard'),[]);
        if (!is_array($stored) || !array_key_exists('extensions',$stored)) {
            return array_merge(self::default_config(),['extensions'=>self::default_extensions()]);
        }
        return self::sanitize($stored);
    }

    public static function sanitize($input): array {
        $input=is_array($input)?$input:[];
        $defaults=self::default_extensions();
        $posted=isset($input['extensions']) && is_array($input['extensions'])?$input['extensions']:[];
        $extensions=[];
        foreach ($defaults as $ext=>$allowed) {
            $extensions[$ext]=isset($posted[$ext]) && '1'===(string)$posted[$ext];
        }
        $raw=$input['max_size_mb']??8;
        $limit=is_scalar($raw) && is_numeric($raw)?(float)$raw:8.0;
        $limit=max(0,min(512,$limit));
        $limit=$limit > 0 ? max(0.1,round($limit,1)) : 0.0;
        $settings=['extensions'=>$extensions,'max_size_mb'=>$limit];
        foreach (['validate_real_mime','block_double_extension','log_blocks'] as $key) {
            $settings[$key]=isset($input[$key]) && '1'===(string)$input[$key];
        }
        return $settings;
    }

    public static function extensions(): array {
        return self::settings()['extensions'];
    }

    public static function config(): array {
        $settings=self::settings();
        unset($settings['extensions']);
        return $settings;
    }

    public static function default_extensions() {
    	return [
    
    		/* ------------------------------------------------------------------
    		 * IMAGENS
    		 * ------------------------------------------------------------------ */
    		'jpg'  => true,
    		'jpeg' => true,
    		'png'  => true,
    		'webp' => true,
    		'avif' => true,
    		'gif'  => true,
    		'bmp'  => false,
    		'tif'  => false,
    		'tiff' => false,
    		'ico'  => false,
    
    		/* SVG is optional and goes through restrictive sanitization before being saved. */
    		'svg'  => false,
    
    		/* ------------------------------------------------------------------
    		 * DOCUMENTOS
    		 * ------------------------------------------------------------------ */
    		'pdf'  => false,
    		'txt'  => false,
    		'rtf'  => false,
    		'doc'  => false,
    		'docx' => false,
    		'odt'  => false,
    
    		/* ------------------------------------------------------------------
    		 * PLANILHAS
    		 * ------------------------------------------------------------------ */
    		'csv'  => false,
    		'xls'  => false,
    		'xlsx' => false,
    		'ods'  => false,
    
    		/* ------------------------------------------------------------------
    		 * APRESENTAÇÕES
    		 * ------------------------------------------------------------------ */
    		'ppt'  => false,
    		'pptx' => false,
    		'odp'  => false,
    
    		/* ------------------------------------------------------------------
    		 * ÁUDIO
    		 * ------------------------------------------------------------------ */
    		'mp3'  => false,
    		'wav'  => false,
    		'ogg'  => false,
    		'oga'  => false,
    		'm4a'  => false,
    		'flac' => false,
    
    		/* ------------------------------------------------------------------
    		 * VÍDEO
    		 * ------------------------------------------------------------------ */
    		'mp4'  => false,
    		'webm' => false,
    		'mov'  => false,
    		'avi'  => false,
    		'mkv'  => false,
    		'm4v'  => false,
    
    		/* ------------------------------------------------------------------
    		 * ARQUIVOS COMPACTADOS
    		 * ------------------------------------------------------------------ */
    		'zip'  => false,
    		'rar'  => false,
    		'7z'   => false,
    		'tar'  => false,
    		'gz'   => false,
    
    		/* ------------------------------------------------------------------
    		 * FONTES
    		 * ------------------------------------------------------------------ */
    		'ttf'   => false,
    		'otf'   => false,
    		'woff'  => false,
    		'woff2' => false,
    	];
    }

    public static function default_config() {
    	return [
    		/*
    		 * Per-file limit of this plugin, in MB.
    		 * 0 adds no extra limit and keeps only the PHP, server and WordPress limits.
    		 */
    		'max_size_mb'       => 8,
    
    		/* Checks the real MIME type when technically useful and safe. */
    		'validate_real_mime'       => true,
    
    		/* Blocks names such as shell.php.jpg and file.exe.png. */
    		'block_double_extension' => true,
    
    		/* Records blocks in the module's local log file. */
    		'log_blocks'     => false,
    	];
    }

    public static function mime_map() {
    	return [
    		'jpg'   => [ 'image/jpeg' ],
    		'jpeg'  => [ 'image/jpeg' ],
    		'png'   => [ 'image/png' ],
    		'webp'  => [ 'image/webp' ],
    		'avif'  => [ 'image/avif' ],
    		'gif'   => [ 'image/gif' ],
    		'bmp'   => [ 'image/bmp', 'image/x-ms-bmp' ],
    		'tif'   => [ 'image/tiff' ],
    		'tiff'  => [ 'image/tiff' ],
    		'ico'   => [ 'image/x-icon', 'image/vnd.microsoft.icon' ],
    		'svg'   => [ 'image/svg+xml' ],
    
    		'pdf'   => [ 'application/pdf' ],
    		'txt'   => [ 'text/plain' ],
    		'rtf'   => [ 'application/rtf', 'text/rtf' ],
    		'doc'   => [ 'application/msword', 'application/cdfv2', 'application/x-ole-storage' ],
    		'docx'  => [ 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip' ],
    		'odt'   => [ 'application/vnd.oasis.opendocument.text', 'application/zip' ],
    
    		'csv'   => [ 'text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel' ],
    		'xls'   => [ 'application/vnd.ms-excel', 'application/cdfv2', 'application/x-ole-storage' ],
    		'xlsx'  => [ 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip' ],
    		'ods'   => [ 'application/vnd.oasis.opendocument.spreadsheet', 'application/zip' ],
    
    		'ppt'   => [ 'application/vnd.ms-powerpoint', 'application/cdfv2', 'application/x-ole-storage' ],
    		'pptx'  => [ 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip' ],
    		'odp'   => [ 'application/vnd.oasis.opendocument.presentation', 'application/zip' ],
    
    		'mp3'   => [ 'audio/mpeg', 'audio/mp3' ],
    		'wav'   => [ 'audio/wav', 'audio/x-wav', 'audio/vnd.wave' ],
    		'ogg'   => [ 'audio/ogg', 'application/ogg' ],
    		'oga'   => [ 'audio/ogg', 'application/ogg' ],
    		'm4a'   => [ 'audio/mp4', 'audio/x-m4a' ],
    		'flac'  => [ 'audio/flac', 'audio/x-flac' ],
    
    		'mp4'   => [ 'video/mp4', 'application/mp4' ],
    		'webm'  => [ 'video/webm' ],
    		'mov'   => [ 'video/quicktime' ],
    		'avi'   => [ 'video/x-msvideo', 'video/avi' ],
    		'mkv'   => [ 'video/x-matroska' ],
    		'm4v'   => [ 'video/x-m4v', 'video/mp4' ],
    
    		'zip'   => [ 'application/zip', 'application/x-zip-compressed' ],
    		'rar'   => [ 'application/vnd.rar', 'application/x-rar-compressed' ],
    		'7z'    => [ 'application/x-7z-compressed' ],
    		'tar'   => [ 'application/x-tar' ],
    		'gz'    => [ 'application/gzip', 'application/x-gzip' ],
    
    		'ttf'   => [ 'font/ttf', 'application/x-font-ttf', 'application/font-sfnt' ],
    		'otf'   => [ 'font/otf', 'application/x-font-opentype', 'application/font-sfnt' ],
    		'woff'  => [ 'font/woff', 'application/font-woff', 'application/x-font-woff' ],
    		'woff2' => [ 'font/woff2', 'application/font-woff2' ],
    	];
    }

    public static function hard_blocked_extensions() {
    	return [
    		'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar',
    		'asp', 'aspx', 'jsp', 'jspx',
    		'cgi', 'pl', 'py', 'rb',
    		'sh', 'bash', 'zsh',
    		'exe', 'dll', 'com', 'msi',
    		'bat', 'cmd', 'ps1',
    		'vbs', 'vbe', 'wsf',
    		'jar',
    		'htaccess', 'ini',
    		'js', 'mjs',
    		'html', 'htm', 'xhtml',
    	];
    }

    public static function get_extension( $filename ) {
    	$extension = pathinfo( (string) $filename, PATHINFO_EXTENSION );
    	return strtolower( sanitize_key( $extension ) );
    }

    public static function primary_mime( $extension ) {
    	$map = self::mime_map();
    
    	if ( empty( $map[ $extension ] ) || ! is_array( $map[ $extension ] ) ) {
    		return false;
    	}
    
    	return $map[ $extension ][0];
    }

    public static function filter_upload_mimes( $mimes ) {
    	$control = self::extensions();
    	$allowed = [];
    
    	foreach ( $control as $extension => $enabled ) {
    		$extension = strtolower( sanitize_key( $extension ) );
    
    		if ( true !== $enabled ) {
    			continue;
    		}
    
    		/* SVG is announced to WordPress only when sanitization is available. */
		if ( 'svg' === $extension && ! SvgSanitizer::available() ) {
			continue;
		}
    
    		if ( in_array( $extension, self::hard_blocked_extensions(), true ) ) {
    			continue;
    		}
    
    		$mime = self::primary_mime( $extension );
    
    		if ( $mime ) {
    			$allowed[ $extension ] = $mime;
    		}
    	}
    
    	return $allowed;
    }

    /** Adjusts the WordPress MIME check only when that exact temporary file went through the sanitizer. */
    public static function filter_filetype_and_ext( $data, $file, $filename, $mimes = null, $real_mime = false ) {
        if ( ! is_array( $data ) || ! is_string( $file ) || 'svg' !== self::get_extension( $filename ) || empty( self::extensions()['svg'] ) ) {
            return $data;
        }
        $real_path = realpath( $file );
        if ( false === $real_path || ! isset( self::$sanitized_svg_files[$real_path] ) ) {
            return $data;
        }
        $current_hash = @hash_file( 'sha256', $real_path );
        if ( ! is_string( $current_hash ) || ! hash_equals( self::$sanitized_svg_files[$real_path], $current_hash ) ) {
            return $data;
        }
        $data['ext'] = 'svg';
        $data['type'] = 'image/svg+xml';
        $data['proper_filename'] = false;
        return $data;
    }

    public static function upload_size_limit( $size ) {
    	$config = self::config();
    	$max_mb = isset( $config['max_size_mb'] ) ? (float) $config['max_size_mb'] : 0;
    
    	if ( $max_mb <= 0 ) {
    		return $size;
    	}
    
    	$plugin_limit = (int) round( $max_mb * MB_IN_BYTES );
    
    	if ( $size > 0 ) {
    		return min( (int) $size, $plugin_limit );
    	}
    
    	return $plugin_limit;
    }

    public static function plupload_settings( $settings ) {
    	$config = self::config();
    	$max_mb = isset( $config['max_size_mb'] ) ? (float) $config['max_size_mb'] : 0;
    
    	if ( $max_mb > 0 ) {
    		$settings['filters']['max_file_size'] = (int) round( $max_mb * MB_IN_BYTES ) . 'b';
    	}
    
    	return $settings;
    }

    /** Clearer uploader errors where WordPress loaded its uploader scripts on this screen. */
    public static function uploader_messages() {
    	if ( ! is_admin() || ! current_user_can( 'upload_files' ) ) {
    		return;
    	}
    	if ( ! wp_script_is( 'plupload-handlers', 'enqueued' ) && ! wp_script_is( 'wp-plupload', 'enqueued' ) ) {
    		return;
    	}

    	$config = self::config();
    	$max_mb = isset( $config['max_size_mb'] ) ? (float) $config['max_size_mb'] : 0;
    	$too_large = $max_mb > 0
    		/* translators: 1: placeholder kept for the file name (%s), 2: size limit in MB. */
    		? sprintf( __( 'UPLOAD BLOCKED — %1$s exceeds the maximum of %2$s MB per file.', 'nibwoz-admin-control' ), '%s', number_format_i18n( $max_mb, 1 ) )
    		/* translators: %s: file name. */
    		: __( 'UPLOAD BLOCKED — %s exceeds the maximum upload size on this site.', 'nibwoz-admin-control' );

    	wp_enqueue_style( 'nwzac-upload-messages', plugins_url( 'assets/upload-messages.css', \NIBWOZ\AdminControl\FILE ), [], \NIBWOZ\AdminControl\VERSION );
    	wp_enqueue_script( 'nwzac-upload-messages', plugins_url( 'assets/upload-messages.js', \NIBWOZ\AdminControl\FILE ), [], \NIBWOZ\AdminControl\VERSION, true );
    	wp_localize_script( 'nwzac-upload-messages', 'nwzacUploadMessages', [
    		'invalidFiletype' => __( 'UPLOAD BLOCKED — This file type is not allowed on this site.', 'nibwoz-admin-control' ),
    		'fileTooLarge'    => $too_large,
    		'securityError'   => __( 'UPLOAD BLOCKED — The file was rejected by a security rule.', 'nibwoz-admin-control' ),
    		'uploadFailed'    => __( 'UPLOAD BLOCKED — The file could not be uploaded. Check that the file type is allowed and that it is within the configured size limit.', 'nibwoz-admin-control' ),
    	] );
    }

    public static function bytes_to_mb( $bytes ) {
    	return number_format_i18n( (float) $bytes / MB_IN_BYTES, 2 );
    }

    private const LOG_TOKEN_OPTION = 'nwzac_upload_log_token';
    private const LOG_MAX_BYTES = 1048576;
    private const LOG_KEEP_BYTES = 524288;

    /** Folder for the block log, inside uploads so plugin updates keep it. */
    public static function log_dir(): string {
        $uploads = wp_upload_dir( null, false );
        return trailingslashit( $uploads['basedir'] ) . 'nibwoz-admin-control';
    }

    /** Log file with an unguessable name, since not every server honours .htaccess. */
    public static function log_file_path(): string {
        $token = get_option( self::LOG_TOKEN_OPTION, '' );
        if ( ! is_string( $token ) || ! preg_match( '/^[a-z0-9]{24}$/', $token ) ) {
            $token = strtolower( wp_generate_password( 24, false, false ) );
            update_option( self::LOG_TOKEN_OPTION, $token, false );
        }
        return trailingslashit( self::log_dir() ) . 'upload-guard-' . $token . '.log';
    }

    /** WP_Filesystem with direct access only; logging never asks for credentials. */
    private static function filesystem() {
        global $wp_filesystem;
        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        if ( 'direct' !== get_filesystem_method() ) {
            return null;
        }
        if ( ! $wp_filesystem instanceof \WP_Filesystem_Base ) {
            WP_Filesystem();
        }
        return $wp_filesystem instanceof \WP_Filesystem_Base ? $wp_filesystem : null;
    }

    private static function prepare_log_dir( $fs ): bool {
        $dir = self::log_dir();
        if ( ! wp_mkdir_p( $dir ) || ! wp_is_writable( $dir ) ) {
            return false;
        }
        $guards = [
            'index.php'  => "<?php\n// Silence is golden.\n",
            '.htaccess'  => "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
            'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n",
        ];
        foreach ( $guards as $name => $contents ) {
            $path = trailingslashit( $dir ) . $name;
            if ( ! $fs->exists( $path ) ) {
                $fs->put_contents( $path, $contents, FS_CHMOD_FILE );
            }
        }
        return true;
    }

    public static function log( $reason, $filename = '' ) {
        $config = self::config();
        if ( empty( $config['log_blocks'] ) ) {
            return;
        }
        $fs = self::filesystem();
        if ( ! $fs || ! self::prepare_log_dir( $fs ) ) {
            return;
        }

        $safe_filename = sanitize_text_field( wp_basename( (string) $filename ) );
        $safe_filename = function_exists( 'mb_substr' ) ? mb_substr( $safe_filename, 0, 255, 'UTF-8' ) : substr( $safe_filename, 0, 255 );
        if ( '' === $safe_filename ) {
            $safe_filename = '(no name)';
        }
        $encoded_filename = wp_json_encode( $safe_filename, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        if ( ! is_string( $encoded_filename ) ) {
            $encoded_filename = '"(no name)"';
        }
        $extension = self::get_extension( (string) $filename );
        $entry = sprintf(
            "[%s UTC] blocked | file=%s | extension=%s | reason=%s\n",
            gmdate( 'Y-m-d H:i:s' ),
            $encoded_filename,
            '' !== $extension ? '.' . $extension : '(none)',
            sanitize_key( (string) $reason ) ?: 'upload_rejected'
        );

        $path = self::log_file_path();
        if ( ! $fs->exists( $path ) ) {
            $fs->put_contents( $path, '', FS_CHMOD_FILE );
        } elseif ( (int) $fs->size( $path ) > self::LOG_MAX_BYTES ) {
            // shortcut: rotation still reads and rewrites the file, so a block logged during it can be lost; it happens once per ~512 KB of log.
            $current = substr( (string) $fs->get_contents( $path ), -self::LOG_KEEP_BYTES );
            $newline = strpos( $current, "\n" );
            $fs->put_contents( $path, false === $newline ? '' : substr( $current, $newline + 1 ), FS_CHMOD_FILE );
        }
        // Appending under an exclusive lock keeps blocks logged at the same time by other requests; WP_Filesystem has no append.
        file_put_contents( $path, $entry, FILE_APPEND | LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- WP_Filesystem offers no append or lock; rewriting the whole file loses concurrent entries. Only reached with the direct filesystem method (checked in filesystem()).
    }

    /** Removes the log folder; used by uninstall.php when settings cleanup is enabled. */
    public static function delete_log(): void {
        $fs = self::filesystem();
        $dir = self::log_dir();
        if ( $fs && $fs->is_dir( $dir ) ) {
            $fs->delete( $dir, true );
        }
        delete_option( self::LOG_TOKEN_OPTION );
    }

    public static function download_log(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'nibwoz-admin-control' ), '', [ 'response' => 403 ] );
        }
        check_admin_referer( 'nwzac_upload_guard_download_log' );
        $fs = self::filesystem();
        $path = self::log_file_path();
        if ( ! $fs || ! $fs->is_file( $path ) || ! $fs->is_readable( $path ) ) {
            wp_die( esc_html__( 'The log file does not exist yet or cannot be read.', 'nibwoz-admin-control' ), '', [ 'response' => 404 ] );
        }
        nocache_headers();
        header( 'Content-Type: text/plain; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="nwzac-upload-guard-log.txt"' );
        header( 'X-Content-Type-Options: nosniff' );
        echo $fs->get_contents( $path ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text attachment written by this plugin; HTML escaping would corrupt the download.
        exit;
    }

    public static function block( $file, $message, $reason = 'upload_rejected' ) {
    	$filename      = isset( $file['name'] ) ? (string) $file['name'] : '';
    	/* translators: %s: reason the upload was blocked. */
    	$file['error'] = sprintf( __( 'UPLOAD BLOCKED — %s', 'nibwoz-admin-control' ), $message );

    	self::log( sanitize_key( $reason ), $filename );
    
    	return $file;
    }

    public static function has_dangerous_inner_extension( $filename ) {
    	$basename = strtolower( wp_basename( (string) $filename ) );
    	$parts    = explode( '.', $basename );
    
    	if ( count( $parts ) < 3 ) {
    		return false;
    	}
    
    	/* Removes the name and the final extension. */
    	array_shift( $parts );
    	array_pop( $parts );
    
    	$blocked = self::hard_blocked_extensions();
    
    	foreach ( $parts as $part ) {
    		$part = sanitize_key( $part );
    
    		if ( in_array( $part, $blocked, true ) ) {
    			return $part;
    		}
    	}
    
    	return false;
    }

    public static function detect_real_mime( $tmp_name ) {
    	if ( ! is_string( $tmp_name ) || '' === $tmp_name || ! is_readable( $tmp_name ) ) {
    		return false;
    	}
    
    	if ( ! function_exists( 'finfo_open' ) || ! defined( 'FILEINFO_MIME_TYPE' ) ) {
    		return false;
    	}
    
    	$finfo = finfo_open( FILEINFO_MIME_TYPE );
    
    	if ( ! $finfo ) {
    		return false;
    	}
    
    	$mime = finfo_file( $finfo, $tmp_name );
    	finfo_close( $finfo );
    
    	if ( ! is_string( $mime ) || '' === $mime ) {
    		return false;
    	}
    
    	/* Removes occasional parameters such as charset. */
    	$mime = strtolower( trim( explode( ';', $mime, 2 )[0] ) );
    
    	return $mime;
    }

    public static function validate_image( $tmp_name, $extension ) {
    	$map = self::mime_map();
    
    	if ( empty( $map[ $extension ] ) ) {
    		return false;
    	}

    	/*
    	 * wp_get_image_mime() inspects the image content.
    	 * It is preferred over the MIME type sent by the browser.
    	 */
    	if ( function_exists( 'wp_get_image_mime' ) ) {
    		$real = wp_get_image_mime( $tmp_name );
    
    		if ( $real && in_array( strtolower( $real ), $map[ $extension ], true ) ) {
    			return true;
    		}
    
    		return false;
    	}
    
    	/* Fallback raro: usa Fileinfo. */
    	$real = self::detect_real_mime( $tmp_name );
    
    	return $real && in_array( $real, $map[ $extension ], true );
    }

    /** Sanitizes the temporary file and only then lets the native flow continue. */
    private static function sanitize_svg_upload( &$file ): bool {
        if ( ! SvgSanitizer::available() ) { return false; }
        $tmp_name = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
        if ( '' === $tmp_name || is_link( $tmp_name ) || ! is_file( $tmp_name ) || ! is_readable( $tmp_name ) || ! wp_is_writable( $tmp_name ) ) { return false; }
        $fs = self::filesystem();
        $directory = realpath( dirname( $tmp_name ) );
        if ( ! $fs || false === $directory ) { return false; }
        $original_size = (int) $fs->size( $tmp_name );
        if ( $original_size < 1 || $original_size > 8388608 ) { return false; }
        $dirty = $fs->get_contents( $tmp_name );
        if ( ! is_string( $dirty ) || strlen( $dirty ) !== $original_size ) { return false; }
        $clean = SvgSanitizer::sanitize( $dirty );
        if ( ! is_string( $clean ) || '' === $clean ) { return false; }
        $replacement = @tempnam( $directory, '.nwzac-svg-' );
        if ( ! is_string( $replacement ) || $directory !== realpath( dirname( $replacement ) ) ) {
            if ( is_string( $replacement ) && is_file( $replacement ) ) { wp_delete_file( $replacement ); }
            return false;
        }
        if ( ! $fs->put_contents( $replacement, $clean ) || strlen( $clean ) !== (int) $fs->size( $replacement ) || ! $fs->move( $replacement, $tmp_name, true ) ) {
            wp_delete_file( $replacement );
            return false;
        }
        $file['size'] = strlen( $clean );
        if ( isset( $file['type'] ) ) { $file['type'] = 'image/svg+xml'; }
        $clean_path = realpath( $tmp_name );
        $clean_hash = false === $clean_path ? false : @hash_file( 'sha256', $clean_path );
        if ( false === $clean_hash || ! is_string( $clean_hash ) ) { return false; }
        self::$sanitized_svg_files[$clean_path] = $clean_hash;
        return true;
    }

    public static function prefilter( $file ) {
		/*
		 * Packages sent through the installer are not Media Library items.
		 * The exception is limited to the official form; WordPress still validates the ZIP
		 * and the package before installing it. Uploads named .zip in general are not exempt.
		 */
		if ( self::is_core_package_upload( $file ) ) {
			return $file;
		}

    	$config  = self::config();
    	$control = self::extensions();
    	$map     = self::mime_map();
    
    	$filename  = isset( $file['name'] ) ? (string) $file['name'] : '';
    	$tmp_name  = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
    	$size      = isset( $file['size'] ) ? (int) $file['size'] : 0;
    	$extension = self::get_extension( $filename );
    
    	/*
    	 * If PHP already reported an upload error, the original error is kept.
    	 */
    	if ( ! empty( $file['error'] ) ) {
    		return $file;
    	}
    
    	/*
    	 * 1) Name without an extension.
    	 */
    	if ( '' === $extension ) {
    		return self::block(
    			$file,
    			sprintf(
    				/* translators: %s: file name. */ __( 'The file "%s" has no recognizable extension.', 'nibwoz-admin-control' ),
    				sanitize_file_name( $filename )
    			), 'missing_extension' );
    	}
    
    	/*
    	 * 2) Hard block of dangerous formats.
    	 */
    	if ( in_array( $extension, self::hard_blocked_extensions(), true ) ) {
    		return self::block(
    			$file,
    			sprintf(
    				/* translators: 1: file name, 2: file extension. */ __( 'The file "%1$s" uses the .%2$s extension, which is always blocked for security.', 'nibwoz-admin-control' ),
    				sanitize_file_name( $filename ),
    				strtoupper( $extension )
    			), 'blocked_extension' );
    	}
    
    			/* SVG continues only when allowed and with sanitization available. */
		if ( 'svg' === $extension && ( empty( $control['svg'] ) || ! SvgSanitizer::available() ) ) {
			return self::block( $file, sprintf( /* translators: %s: file name. */ __( 'The file "%s" is an SVG, but SVG is disabled or the sanitizer is not available on the server.', 'nibwoz-admin-control' ), sanitize_file_name( $filename ) ), 'unsafe_svg' );
		}

		/*
    	 * 4) Unknown extension.
    	 */
    	if ( ! array_key_exists( $extension, $control ) || ! isset( $map[ $extension ] ) ) {
    		return self::block(
    			$file,
    			sprintf(
    				/* translators: 1: file extension, 2: file name. */ __( 'The .%1$s type of the file "%2$s" is not listed in this site\'s upload policy.', 'nibwoz-admin-control' ),
    				strtoupper( $extension ),
    				sanitize_file_name( $filename )
    			), 'unregistered_extension' );
    	}
    
    	/*
    	 * 5) Known extension that is turned off.
    	 */
    	if ( true !== $control[ $extension ] ) {
    		return self::block(
    			$file,
    			sprintf(
    				/* translators: 1: file name, 2: file extension. */ __( 'The file "%1$s" was not uploaded because .%2$s files are disabled on this site.', 'nibwoz-admin-control' ),
    				sanitize_file_name( $filename ),
    				strtoupper( $extension )
    			), 'extension_disabled' );
    	}
    
    	/*
    	 * 6) Dangerous extension hidden in the middle of the name.
    	 */
    	if ( ! empty( $config['block_double_extension'] ) ) {
    		$inner = self::has_dangerous_inner_extension( $filename );
    
    		if ( $inner ) {
    			return self::block(
    				$file,
    				sprintf(
    					/* translators: 1: file name, 2: file extension. */ __( 'The file "%1$s" contains the potentially dangerous extension ".%2$s" in its name.', 'nibwoz-admin-control' ),
    					sanitize_file_name( $filename ),
    					strtoupper( $inner )
    				), 'double_extension' );
    		}
    	}
    
    	/*
    	 * 7) Extra size limit.
    	 */
    	$max_mb = isset( $config['max_size_mb'] ) ? (float) $config['max_size_mb'] : 0;
    
    	if ( $max_mb > 0 ) {
    		$max_bytes = (int) round( $max_mb * MB_IN_BYTES );
    
    		if ( $size > $max_bytes ) {
    			return self::block(
    				$file,
    				sprintf(
    					/* translators: 1: file name, 2: file size in MB, 3: size limit in MB. */ __( 'The file "%1$s" is %2$s MB. The limit on this site is %3$s MB.', 'nibwoz-admin-control' ),
    					sanitize_file_name( $filename ),
    					self::bytes_to_mb( $size ),
					number_format_i18n( $max_mb, 1 )
    				), 'size_limit' );
    		}
    	}
    
    	/*
    	 * 8) Content and MIME validation.
    	 */
		if ( 'svg' === $extension && ! self::sanitize_svg_upload( $file ) ) {
			return self::block( $file, sprintf( /* translators: %s: file name. */ __( 'The SVG "%s" was refused by the safe sanitizer or exceeded the 8 MB SVG limit.', 'nibwoz-admin-control' ), sanitize_file_name( $filename ) ), 'unsafe_svg' );
		}

    	if ( ! empty( $config['validate_real_mime'] ) && $tmp_name ) {
    
    		/* Images get stricter content validation. */
    		if ( 'svg' === $extension ) {
				// The XML was already validated and rewritten by the restrictive sanitizer above.
			} elseif ( 0 === strpos( $map[ $extension ][0], 'image/' ) ) {
    			if ( ! self::validate_image( $tmp_name, $extension ) ) {
    				return self::block(
    					$file,
    					sprintf(
    						/* translators: 1: file name, 2: file extension. */ __( 'The content of the file "%1$s" is not a valid .%2$s image.', 'nibwoz-admin-control' ),
    						sanitize_file_name( $filename ),
    						strtoupper( $extension )
    					), 'invalid_image_content' );
    			}
    		} else {
    			$real_mime = self::detect_real_mime( $tmp_name );
    
				/* Fail closed: without a detectable MIME type the file is not safe to accept. */
				if ( ! $real_mime ) {
					return self::block(
						$file,
						sprintf(
							/* translators: %s: file name. */ __( 'The content of the file "%s" could not be validated. The server did not identify a real MIME type, so the upload was refused.', 'nibwoz-admin-control' ),
							sanitize_file_name( $filename )
						), 'mime_unavailable' );
				}

				if ( ! in_array( $real_mime, $map[ $extension ], true ) ) {
    				return self::block(
    					$file,
    					sprintf(
    						/* translators: 1: file name, 2: detected MIME type, 3: file extension. */ __( 'The content of the file "%1$s" was identified as "%2$s", which does not match the .%3$s extension.', 'nibwoz-admin-control' ),
    						sanitize_file_name( $filename ),
    						sanitize_text_field( $real_mime ),
    						strtoupper( $extension )
    					), 'mime_mismatch' );
    			}
    		}
    	}
    
    	return $file;
    }

    private static function is_core_package_upload( $file ): bool {
		global $pagenow;

		if ( ! is_admin() || 'update.php' !== $pagenow || 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) || ! is_array( $file ) ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects the flow; the nonce of that flow is verified below.
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : null;
		$flows = [
			'upload-plugin' => [ 'pluginzip', 'install_plugins', 'plugin-upload' ],
			'upload-theme'  => [ 'themezip', 'install_themes', 'theme-upload' ],
		];
		if ( ! is_string( $action ) || ! isset( $flows[ $action ] ) ) {
			return false;
		}

		[ $field, $capability, $nonce_action ] = $flows[ $action ];
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only checked for presence; the file is validated by WordPress and by this module.
		$posted = $_FILES[ $field ] ?? null;
		$nonce  = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : null;
		if ( ! current_user_can( $capability ) || ! is_array( $posted ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, $nonce_action ) ) {
			return false;
		}

		return isset( $file['name'], $file['tmp_name'], $posted['name'], $posted['tmp_name'] )
			&& is_string( $file['name'] ) && is_string( $file['tmp_name'] )
			&& '' !== $file['tmp_name'] && 'zip' === self::get_extension( $file['name'] )
			&& $file['name'] === $posted['name'] && $file['tmp_name'] === $posted['tmp_name'];
    }

    /** Allowed formats shown inside the WordPress uploader, next to the maximum upload size. */
    public static function upload_ui_note(): void {
        if ( ! current_user_can( 'upload_files' ) ) {
            return;
        }
        $enabled = [];
        foreach ( self::extensions() as $ext => $status ) {
            if ( true === $status && ( 'svg' !== $ext || SvgSanitizer::available() ) && ! in_array( $ext, self::hard_blocked_extensions(), true ) ) {
                $enabled[] = strtoupper( $ext );
            }
        }
        $config = self::config();
        $limit  = isset( $config['max_size_mb'] ) ? (float) $config['max_size_mb'] : 0;
        echo '<p class="max-upload-size nwzac-upload-allowed">';
        if ( $enabled ) {
            /* translators: %s: comma-separated list of allowed file extensions. */
            echo esc_html( sprintf( __( 'Formats allowed by Upload protection: %s.', 'nibwoz-admin-control' ), implode( ', ', $enabled ) ) );
        } else {
            echo esc_html__( 'Upload protection does not allow any file type right now.', 'nibwoz-admin-control' );
        }
        if ( $limit > 0 ) {
            /* translators: %s: maximum file size in MB. */
            echo ' ' . esc_html( sprintf( __( 'Upload protection limit: %s MB per file.', 'nibwoz-admin-control' ), number_format_i18n( $limit, 1 ) ) );
        }
        echo '</p>';
    }
}
