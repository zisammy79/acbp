<?php
/**
 * Bounded Gemini CLI runtime adapter with deterministic classification.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Gemini_CLI_Runner {

    const RUNNER_VERSION = '2026-06-19-gemini-cli-runner-v1';

    const HTML_BEGIN = 'ACBP_ARTICLE_HTML_BEGIN';
    const HTML_END   = 'ACBP_ARTICLE_HTML_END';
    const META_BEGIN = 'ACBP_METADATA_JSON_BEGIN';
    const META_END   = 'ACBP_METADATA_JSON_END';

    public static function detect_binary(): array {
        $binary = trim( (string) shell_exec( 'command -v gemini 2>/dev/null' ) );
        return array(
            'found'       => $binary !== '',
            'binary_path' => $binary,
        );
    }

    public static function probe( int $timeout_seconds = 15 ): array {
        $binary = self::detect_binary();
        if ( empty( $binary['found'] ) ) {
            return array(
                'runner_version'         => self::RUNNER_VERSION,
                'binary_path'            => '',
                'available'              => false,
                'non_interactive_flag'   => false,
                'classification'         => 'not_available',
                'message'                => 'Gemini CLI binary not found.',
                'stdout'                 => '',
                'stderr'                 => '',
                'exit_status'            => 127,
                'timed_out'              => false,
            );
        }

        $help = self::run_raw(
            $binary['binary_path'] . ' --help',
            10
        );

        $supports_non_interactive = strpos( $help['stdout'], '--prompt' ) !== false || strpos( $help['stdout'], '-p,' ) !== false;

        $probe = self::run_raw(
            'timeout ' . max( 5, $timeout_seconds ) . 's ' . escapeshellcmd( $binary['binary_path'] ) . " --approval-mode plan --output-format text -p 'Reply with exactly ACBP_PING_OK'",
            $timeout_seconds + 3
        );

        $classification = self::classify_result( $probe );
        return array(
            'runner_version'       => self::RUNNER_VERSION,
            'binary_path'          => $binary['binary_path'],
            'available'            => true,
            'non_interactive_flag' => $supports_non_interactive,
            'classification'       => $classification['code'],
            'message'              => $classification['message'],
            'stdout'               => $probe['stdout'],
            'stderr'               => $probe['stderr'],
            'exit_status'          => $probe['exit_status'],
            'timed_out'            => $probe['timed_out'],
        );
    }

    public static function run_marker_prompt( string $prompt, int $timeout_seconds = 25 ): array {
        $binary = self::detect_binary();
        if ( empty( $binary['found'] ) ) {
            return array(
                'success'        => false,
                'classification' => 'not_available',
                'message'        => 'Gemini CLI binary not found.',
                'html'           => '',
                'metadata'       => array(),
                'stdout'         => '',
                'stderr'         => '',
            );
        }

        $raw = self::run_raw(
            'timeout ' . max( 5, $timeout_seconds ) . 's ' . escapeshellcmd( $binary['binary_path'] ) . ' --approval-mode plan --output-format text -p ' . escapeshellarg( $prompt ),
            $timeout_seconds + 3
        );
        $classification = self::classify_result( $raw );
        $parsed         = self::parse_marker_output( $raw['stdout'] . "\n" . $raw['stderr'] );

        return array(
            'success'        => ! empty( $parsed['html'] ) && is_array( $parsed['metadata'] ) && $classification['code'] === 'success',
            'classification' => $classification['code'],
            'message'        => $classification['message'],
            'html'           => (string) ( $parsed['html'] ?? '' ),
            'metadata'       => is_array( $parsed['metadata'] ?? null ) ? $parsed['metadata'] : array(),
            'stdout'         => $raw['stdout'],
            'stderr'         => $raw['stderr'],
            'exit_status'    => $raw['exit_status'],
            'timed_out'      => $raw['timed_out'],
        );
    }

    public static function parse_marker_output( string $output ): array {
        $html = '';
        $meta = array();

        if ( preg_match( '/' . preg_quote( self::HTML_BEGIN, '/' ) . '\s*(.*?)\s*' . preg_quote( self::HTML_END, '/' ) . '/s', $output, $match ) ) {
            $html = trim( (string) $match[1] );
        }
        if ( preg_match( '/' . preg_quote( self::META_BEGIN, '/' ) . '\s*(\{.*?\})\s*' . preg_quote( self::META_END, '/' ) . '/s', $output, $match ) ) {
            $decoded = json_decode( trim( (string) $match[1] ), true );
            if ( is_array( $decoded ) ) {
                $meta = $decoded;
            }
        }

        return array(
            'html'     => $html,
            'metadata' => $meta,
        );
    }

    private static function run_raw( string $command, int $soft_wait_seconds ): array {
        $output = array();
        $status = 0;
        exec( $command . ' 2>&1', $output, $status );
        $joined = trim( implode( "\n", $output ) );

        return array(
            'stdout'      => $joined,
            'stderr'      => $joined,
            'exit_status' => $status,
            'timed_out'   => $status === 124,
            'wait_hint'   => $soft_wait_seconds,
        );
    }

    private static function classify_result( array $raw ): array {
        $text = (string) ( $raw['stdout'] ?? '' );
        $status = (int) ( $raw['exit_status'] ?? 1 );

        if ( $status === 0 && strpos( $text, 'ACBP_PING_OK' ) !== false ) {
            return array( 'code' => 'success', 'message' => 'Gemini CLI responded in non-interactive mode.' );
        }
        if ( stripos( $text, 'Manual authorization is required but the current session is non-interactive' ) !== false ) {
            return array( 'code' => 'auth_required_noninteractive', 'message' => 'Gemini CLI supports headless mode but current runtime requires interactive/manual auth.' );
        }
        if ( stripos( $text, 'provide a GEMINI_API_KEY' ) !== false || stripos( $text, 'Application Default Credentials' ) !== false ) {
            return array( 'code' => 'auth_required', 'message' => 'Gemini CLI authentication is not configured for this non-interactive runtime.' );
        }
        if ( ! empty( $raw['timed_out'] ) ) {
            return array( 'code' => 'timeout', 'message' => 'Gemini CLI timed out before returning usable output.' );
        }
        if ( $status !== 0 && $text !== '' ) {
            return array( 'code' => 'process_error', 'message' => 'Gemini CLI returned a process error.' );
        }
        if ( $status === 0 && trim( $text ) === '' ) {
            return array( 'code' => 'invalid_output', 'message' => 'Gemini CLI returned empty output.' );
        }
        return array( 'code' => 'blocked', 'message' => 'Gemini CLI runtime is blocked or unusable in the current session.' );
    }
}
