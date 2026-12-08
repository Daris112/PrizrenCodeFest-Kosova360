<?php

namespace Tests\Unit\Services\AI\Gateway;

use App\Services\AI\Gateway\AiTransportDiagnostics;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\TransferStats;
use Illuminate\Http\Client\ConnectionException;
use PHPUnit\Framework\TestCase;

class AiTransportDiagnosticsTest extends TestCase
{
    public function test_dns_resolution_failure_keeps_only_the_curl_number_and_category(): void
    {
        $diagnostics = $this->diagnostics('cURL error 6: Could not resolve host: api.openai.com');

        self::assertSame('dns_resolution_failure', $diagnostics['transport_category']);
        self::assertSame(6, $diagnostics['curl_errno']);
    }

    public function test_connection_refused_is_classified_without_retaining_the_message(): void
    {
        $diagnostics = $this->diagnostics('cURL error 7: Connection refused by peer');

        self::assertSame('connection_refused', $diagnostics['transport_category']);
        self::assertSame(7, $diagnostics['curl_errno']);
    }

    public function test_generic_curl_connect_failure_is_not_overstated_as_connection_refused(): void
    {
        $diagnostics = $this->diagnostics('cURL error 7: Failed to connect to the host');

        self::assertSame('connection_failure', $diagnostics['transport_category']);
        self::assertSame(7, $diagnostics['curl_errno']);
    }

    public function test_connection_timeout_is_classified_from_the_curl_error(): void
    {
        $diagnostics = $this->diagnostics('cURL error 28: Operation timed out');

        self::assertSame('connection_timeout', $diagnostics['transport_category']);
        self::assertSame(28, $diagnostics['curl_errno']);
    }

    public function test_certificate_failure_is_classified_without_retaining_certificate_details(): void
    {
        $diagnostics = $this->diagnostics('cURL error 60: SSL certificate problem: unable to get local issuer certificate');

        self::assertSame('tls_certificate_failure', $diagnostics['transport_category']);
        self::assertSame(60, $diagnostics['curl_errno']);
    }

    public function test_tls_handshake_failure_is_classified(): void
    {
        $diagnostics = $this->diagnostics('cURL error 35: SSL connect error');

        self::assertSame('tls_handshake_failure', $diagnostics['transport_category']);
        self::assertSame(35, $diagnostics['curl_errno']);
    }

    public function test_connection_reset_is_classified_from_the_transport_error(): void
    {
        $diagnostics = $this->diagnostics('cURL error 56: Recv failure: Connection was reset');

        self::assertSame('connection_reset', $diagnostics['transport_category']);
        self::assertSame(56, $diagnostics['curl_errno']);
    }

    public function test_unrecognized_transport_failure_uses_a_safe_fallback_category(): void
    {
        $diagnostics = $this->diagnostics('Stream transport failed with private diagnostic content');

        self::assertSame('other_transport_failure', $diagnostics['transport_category']);
        self::assertArrayNotHasKey('curl_errno', $diagnostics);
        self::assertStringNotContainsString('private diagnostic content', json_encode($diagnostics, JSON_THROW_ON_ERROR));
    }

    public function test_diagnostic_sanitizer_drops_unapproved_values(): void
    {
        $diagnostics = AiTransportDiagnostics::sanitize([
            'transport_category' => 'connection_timeout',
            'curl_errno' => 28,
            'transport_exception_class' => ConnectionException::class,
            'raw_exception_message' => 'Bearer private-token and private prompt',
            'request_url' => 'https://api.example.test/private?key=secret',
            'curl_errno_untrusted' => 999,
        ]);

        self::assertSame([
            'transport_exception_class' => ConnectionException::class,
            'transport_category' => 'connection_timeout',
            'curl_errno' => 28,
        ], $diagnostics);
    }

    public function test_successful_transfer_stats_capture_peer_and_phase_durations(): void
    {
        $diagnostics = AiTransportDiagnostics::fromTransferStats(new TransferStats(
            new Request('POST', 'https://api.openai.com/v1/responses'),
            new Response(200),
            0.125,
            null,
            [
                'primary_ip' => '203.0.113.10',
                'namelookup_time' => 0.01,
                'connect_time' => 0.04,
                'appconnect_time' => 0.08,
                'total_time' => 0.125,
                'url' => 'https://api.example.test/private?token=sentinel',
            ],
        ), 'civic_assistant_chat', '47fdf22e-924c-46e8-8a39-14e28aed407e');

        self::assertSame('203.0.113.10', $diagnostics['peer_ip']);
        self::assertSame(10.0, $diagnostics['dns_lookup_ms']);
        self::assertSame(30.0, $diagnostics['tcp_connect_ms']);
        self::assertSame(40.0, $diagnostics['tls_handshake_ms']);
        self::assertSame(125.0, $diagnostics['total_transfer_ms']);
        self::assertSame(true, $diagnostics['http_response_received']);
        self::assertSame('response_received', $diagnostics['transport_stage']);
        self::assertSame('civic_assistant_chat', $diagnostics['operation']);
        self::assertSame('47fdf22e-924c-46e8-8a39-14e28aed407e', $diagnostics['correlation_id']);
        self::assertStringNotContainsString('private?token=sentinel', json_encode($diagnostics, JSON_THROW_ON_ERROR));
    }

    public function test_failed_transfer_stats_classify_the_tcp_stage_and_reject_sensitive_values(): void
    {
        $diagnostics = AiTransportDiagnostics::fromTransferStats(new TransferStats(
            new Request('POST', 'https://api.openai.com/v1/responses?sentinel-prompt'),
            null,
            0.025,
            'cURL error 7: Connection refused; Authorization: Bearer sentinel-api-key; prompt=sentinel-prompt',
            [
                'primary_ip' => 'Bearer sentinel-api-key',
                'namelookup_time' => 0.005,
                'connect_time' => 0,
                'appconnect_time' => 0,
                'total_time' => 0.025,
                'private_stat' => 'sentinel-private-value',
            ],
        ), 'civic_assistant_chat', '47fdf22e-924c-46e8-8a39-14e28aed407e');
        $serialized = json_encode($diagnostics, JSON_THROW_ON_ERROR);

        self::assertSame('connection_refused', $diagnostics['transport_category']);
        self::assertSame(7, $diagnostics['curl_errno']);
        self::assertSame('tcp_connection', $diagnostics['transport_stage']);
        self::assertSame(false, $diagnostics['http_response_received']);
        self::assertSame(5.0, $diagnostics['dns_lookup_ms']);
        self::assertSame(0.0, $diagnostics['tcp_connect_ms']);
        self::assertArrayNotHasKey('peer_ip', $diagnostics);
        self::assertStringNotContainsString('sentinel-api-key', $serialized);
        self::assertStringNotContainsString('sentinel-prompt', $serialized);
        self::assertStringNotContainsString('sentinel-private-value', $serialized);
    }

    public function test_failure_after_tls_is_classified_as_a_post_connection_failure(): void
    {
        $request = new Request('POST', 'https://api.openai.com/v1/responses');
        $guzzleException = new ConnectException('cURL error 56: Recv failure: Connection was reset', $request);
        $exception = new ConnectionException($guzzleException->getMessage(), previous: $guzzleException);
        $diagnostics = AiTransportDiagnostics::fromTransferStats(new TransferStats(
            $request,
            null,
            0.2,
            $guzzleException,
            [
                'namelookup_time' => 0.01,
                'connect_time' => 0.04,
                'appconnect_time' => 0.08,
                'total_time' => 0.2,
            ],
        ), 'civic_assistant_chat', '47fdf22e-924c-46e8-8a39-14e28aed407e', $exception);

        self::assertSame('connection_reset', $diagnostics['transport_category']);
        self::assertSame('post_connection', $diagnostics['transport_stage']);
        self::assertSame(56, $diagnostics['curl_errno']);
        self::assertSame(30.0, $diagnostics['tcp_connect_ms']);
        self::assertSame(40.0, $diagnostics['tls_handshake_ms']);
    }

    public function test_dns_failure_is_assigned_to_the_resolution_stage(): void
    {
        $request = new Request('POST', 'https://api.openai.com/v1/responses');
        $guzzleException = new ConnectException('cURL error 6: Could not resolve host', $request);
        $exception = new ConnectionException($guzzleException->getMessage(), previous: $guzzleException);
        $diagnostics = AiTransportDiagnostics::fromTransferStats(
            new TransferStats($request, null, 0.01, $guzzleException),
            'civic_assistant_chat',
            '47fdf22e-924c-46e8-8a39-14e28aed407e',
            $exception,
        );

        self::assertSame('dns_resolution_failure', $diagnostics['transport_category']);
        self::assertSame('dns_resolution', $diagnostics['transport_stage']);
        self::assertSame(6, $diagnostics['curl_errno']);
    }

    public function test_tls_failure_is_assigned_to_the_handshake_stage(): void
    {
        $request = new Request('POST', 'https://api.openai.com/v1/responses');
        $guzzleException = new ConnectException('cURL error 35: SSL connect error', $request);
        $exception = new ConnectionException($guzzleException->getMessage(), previous: $guzzleException);
        $diagnostics = AiTransportDiagnostics::fromTransferStats(
            new TransferStats($request, null, 0.02, $guzzleException, [
                'namelookup_time' => 0.005,
                'connect_time' => 0.01,
                'appconnect_time' => 0,
            ]),
            'civic_assistant_chat',
            '47fdf22e-924c-46e8-8a39-14e28aed407e',
            $exception,
        );

        self::assertSame('tls_handshake_failure', $diagnostics['transport_category']);
        self::assertSame('tls_handshake', $diagnostics['transport_stage']);
        self::assertSame(35, $diagnostics['curl_errno']);
    }

    public function test_sanitizer_accepts_only_valid_transfer_metadata_values(): void
    {
        $diagnostics = AiTransportDiagnostics::sanitize([
            'operation' => 'civic_assistant_chat',
            'correlation_id' => '47fdf22e-924c-46e8-8a39-14e28aed407e',
            'peer_ip' => 'sentinel-private-ip',
            'dns_lookup_ms' => 'sentinel-duration',
            'tcp_connect_ms' => 3.5,
            'tls_handshake_ms' => INF,
            'total_transfer_ms' => 4000000,
            'http_response_received' => true,
            'transport_stage' => 'sentinel-stage',
            'sensitive_headers' => 'Bearer sentinel-api-key',
        ]);

        self::assertSame([
            'operation' => 'civic_assistant_chat',
            'correlation_id' => '47fdf22e-924c-46e8-8a39-14e28aed407e',
            'tcp_connect_ms' => 3.5,
            'http_response_received' => true,
        ], $diagnostics);
    }

    public function test_all_ai_operations_have_safe_log_names(): void
    {
        foreach ([
            'civic_assistant_chat',
            'reporting_insights',
            'language_translation',
            'community_duplicate_detection',
        ] as $operation) {
            self::assertSame($operation, AiTransportDiagnostics::operationName($operation));
        }

        self::assertSame('unknown', AiTransportDiagnostics::operationName('untrusted operation name'));
    }

    /** @return array<string, int|string> */
    private function diagnostics(string $message): array
    {
        $request = new Request('POST', 'https://api.openai.com/v1/responses');
        $guzzleException = new ConnectException($message, $request);
        $exception = new ConnectionException($message, previous: $guzzleException);

        return AiTransportDiagnostics::fromConnectionException($exception);
    }
}
