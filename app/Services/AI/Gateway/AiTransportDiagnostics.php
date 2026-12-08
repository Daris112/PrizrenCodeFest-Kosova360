<?php

namespace App\Services\AI\Gateway;

use GuzzleHttp\Exception\ConnectException as GuzzleConnectException;
use GuzzleHttp\Exception\NetworkException as GuzzleNetworkException;
use GuzzleHttp\Exception\TransferException as GuzzleTransferException;
use GuzzleHttp\TransferStats;
use Illuminate\Http\Client\ConnectionException;
use Throwable;

final class AiTransportDiagnostics
{
    private const CURL_ERROR_NUMBERS = [5, 6, 7, 16, 28, 35, 51, 52, 55, 56, 58, 60, 77, 83, 90, 91, 92, 96, 97, 98, 101];

    private const TRANSPORT_CATEGORIES = [
        'connection_failure',
        'connection_refused',
        'connection_reset',
        'connection_timeout',
        'dns_resolution_failure',
        'other_transport_failure',
        'tls_certificate_failure',
        'tls_handshake_failure',
        'transport_receive_failure',
        'transport_send_failure',
    ];

    private const OPERATIONS = [
        'civic_assistant_chat',
        'reporting_insights',
        'language_translation',
        'police_report_translation',
        'community_duplicate_detection',
    ];

    private const TRANSFER_STAGES = [
        'dns_resolution',
        'tcp_connection',
        'tls_handshake',
        'post_connection',
        'response_received',
        'unknown',
    ];

    /** @return array<string, bool|float|int|string> */
    public static function fromConnectionException(ConnectionException $exception): array
    {
        $previous = $exception->getPrevious();
        $message = $exception->getMessage();

        if ($previous instanceof GuzzleTransferException) {
            $message .= "\n".$previous->getMessage();
        }

        $curlErrorNumber = self::curlErrorNumber($message);
        $diagnostics = [
            'transport_exception_class' => ConnectionException::class,
            'transport_category' => self::transportCategory($message, $curlErrorNumber),
        ];

        $causeClass = self::guzzleExceptionClass($previous);
        if ($causeClass !== null) {
            $diagnostics['transport_cause_class'] = $causeClass;
        }

        if ($curlErrorNumber !== null) {
            $diagnostics['curl_errno'] = $curlErrorNumber;
        }

        return self::sanitize($diagnostics);
    }

    /**
     * @return array<string, bool|float|int|string>
     */
    public static function fromTransferStats(
        ?TransferStats $stats,
        string $operation,
        string $correlationId,
        ?ConnectionException $exception = null,
    ): array {
        $diagnostics = $exception === null ? [] : self::fromConnectionException($exception);
        $handlerError = $stats?->getHandlerErrorData();
        $handlerErrorMessage = $handlerError instanceof Throwable
            ? $handlerError->getMessage()
            : (is_string($handlerError) ? $handlerError : '');
        $handlerCurlErrorNumber = is_int($handlerError) && in_array($handlerError, self::CURL_ERROR_NUMBERS, true)
            ? $handlerError
            : self::curlErrorNumber($handlerErrorMessage);
        $curlErrorNumber = $diagnostics['curl_errno'] ?? $handlerCurlErrorNumber;

        if ($stats !== null && ! isset($diagnostics['transport_category'])
            && ($handlerErrorMessage !== '' || $handlerCurlErrorNumber !== null)) {
            $diagnostics['transport_category'] = self::transportCategory($handlerErrorMessage, $curlErrorNumber);
        }

        if ($curlErrorNumber !== null && ! isset($diagnostics['curl_errno'])) {
            $diagnostics['curl_errno'] = $curlErrorNumber;
        }

        $diagnostics['operation'] = self::operationName($operation);
        if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i', $correlationId) === 1) {
            $diagnostics['correlation_id'] = $correlationId;
        }

        $handlerStats = $stats?->getHandlerStats() ?? [];
        $primaryIp = $handlerStats['primary_ip'] ?? null;
        if (is_string($primaryIp) && filter_var($primaryIp, FILTER_VALIDATE_IP) !== false) {
            $diagnostics['peer_ip'] = $primaryIp;
        }

        $dnsLookupMilliseconds = self::milliseconds($handlerStats['namelookup_time'] ?? null);
        $connectionMilliseconds = self::milliseconds($handlerStats['connect_time'] ?? null);
        $tlsConnectionMilliseconds = self::milliseconds($handlerStats['appconnect_time'] ?? null);
        $totalTransferMilliseconds = self::milliseconds($handlerStats['total_time'] ?? $stats?->getTransferTime());

        if ($dnsLookupMilliseconds !== null) {
            $diagnostics['dns_lookup_ms'] = $dnsLookupMilliseconds;
        }
        if ($dnsLookupMilliseconds !== null && $connectionMilliseconds !== null) {
            $diagnostics['tcp_connect_ms'] = max(0.0, round($connectionMilliseconds - $dnsLookupMilliseconds, 3));
        }
        if ($connectionMilliseconds !== null && $tlsConnectionMilliseconds !== null) {
            $diagnostics['tls_handshake_ms'] = max(0.0, round($tlsConnectionMilliseconds - $connectionMilliseconds, 3));
        }
        if ($totalTransferMilliseconds !== null) {
            $diagnostics['total_transfer_ms'] = $totalTransferMilliseconds;
        }

        $hasResponse = $stats?->hasResponse() ?? false;
        $diagnostics['http_response_received'] = $hasResponse;
        $diagnostics['transport_stage'] = self::transportStage(
            $diagnostics['transport_category'] ?? null,
            $curlErrorNumber,
            $hasResponse,
            $connectionMilliseconds,
            $tlsConnectionMilliseconds,
        );

        return self::sanitize($diagnostics);
    }

    /** @param array<string, mixed> $diagnostics
     * @return array<string, bool|float|int|string>
     */
    public static function sanitize(array $diagnostics): array
    {
        $safe = [];
        $exceptionClass = $diagnostics['transport_exception_class'] ?? null;
        if ($exceptionClass === ConnectionException::class) {
            $safe['transport_exception_class'] = ConnectionException::class;
        }

        $causeClass = $diagnostics['transport_cause_class'] ?? null;
        if (in_array($causeClass, [GuzzleConnectException::class, GuzzleNetworkException::class, GuzzleTransferException::class], true)) {
            $safe['transport_cause_class'] = $causeClass;
        }

        $category = $diagnostics['transport_category'] ?? null;
        if (is_string($category) && in_array($category, self::TRANSPORT_CATEGORIES, true)) {
            $safe['transport_category'] = $category;
        }

        $curlErrorNumber = $diagnostics['curl_errno'] ?? null;
        if (is_int($curlErrorNumber) && in_array($curlErrorNumber, self::CURL_ERROR_NUMBERS, true)) {
            $safe['curl_errno'] = $curlErrorNumber;
        }

        $providerErrorCode = $diagnostics['provider_error_code'] ?? null;
        if (is_string($providerErrorCode) && preg_match('/\A[a-zA-Z0-9._-]{1,64}\z/', $providerErrorCode) === 1) {
            $safe['provider_error_code'] = $providerErrorCode;
        }

        $operation = $diagnostics['operation'] ?? null;
        if (is_string($operation) && in_array($operation, self::OPERATIONS, true)) {
            $safe['operation'] = $operation;
        }

        $correlationId = $diagnostics['correlation_id'] ?? null;
        if (is_string($correlationId) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i', $correlationId) === 1) {
            $safe['correlation_id'] = $correlationId;
        }

        $peerIp = $diagnostics['peer_ip'] ?? null;
        if (is_string($peerIp) && filter_var($peerIp, FILTER_VALIDATE_IP) !== false) {
            $safe['peer_ip'] = $peerIp;
        }

        foreach (['dns_lookup_ms', 'tcp_connect_ms', 'tls_handshake_ms', 'total_transfer_ms'] as $durationKey) {
            $duration = $diagnostics[$durationKey] ?? null;
            if ((is_int($duration) || is_float($duration)) && is_finite((float) $duration)
                && $duration >= 0 && $duration <= 3600000) {
                $safe[$durationKey] = round((float) $duration, 3);
            }
        }

        $responseReceived = $diagnostics['http_response_received'] ?? null;
        if (is_bool($responseReceived)) {
            $safe['http_response_received'] = $responseReceived;
        }

        $transportStage = $diagnostics['transport_stage'] ?? null;
        if (is_string($transportStage) && in_array($transportStage, self::TRANSFER_STAGES, true)) {
            $safe['transport_stage'] = $transportStage;
        }

        return $safe;
    }

    private static function milliseconds(mixed $seconds): ?float
    {
        if ((! is_float($seconds) && ! is_int($seconds)) || ! is_finite((float) $seconds)
            || $seconds < 0 || $seconds > 3600) {
            return null;
        }

        return round((float) $seconds * 1000, 3);
    }

    private static function transportStage(
        mixed $category,
        ?int $curlErrorNumber,
        bool $hasResponse,
        ?float $connectionMilliseconds,
        ?float $tlsConnectionMilliseconds,
    ): string {
        if ($hasResponse) {
            return 'response_received';
        }

        if ($category === 'dns_resolution_failure') {
            return 'dns_resolution';
        }

        if (in_array($category, ['tls_certificate_failure', 'tls_handshake_failure'], true)) {
            return 'tls_handshake';
        }

        if ($curlErrorNumber === 7 || $category === 'connection_refused') {
            return 'tcp_connection';
        }

        if (in_array($category, ['connection_reset', 'transport_receive_failure', 'transport_send_failure'], true)
            || ($tlsConnectionMilliseconds !== null && $tlsConnectionMilliseconds > 0)) {
            return 'post_connection';
        }

        if ($connectionMilliseconds !== null && $connectionMilliseconds > 0) {
            return 'tls_handshake';
        }

        if (in_array($curlErrorNumber, [5, 6], true)) {
            return 'dns_resolution';
        }

        return 'unknown';
    }

    public static function operationName(string $operation): string
    {
        return in_array($operation, self::OPERATIONS, true) ? $operation : 'unknown';
    }

    private static function guzzleExceptionClass(?Throwable $exception): ?string
    {
        if ($exception instanceof GuzzleConnectException) {
            return GuzzleConnectException::class;
        }

        if ($exception instanceof GuzzleNetworkException) {
            return GuzzleNetworkException::class;
        }

        return $exception instanceof GuzzleTransferException ? GuzzleTransferException::class : null;
    }

    private static function curlErrorNumber(string $message): ?int
    {
        if (preg_match('/\bcURL error ([0-9]{1,3}):/i', $message, $matches) !== 1) {
            return null;
        }

        $errorNumber = (int) $matches[1];

        return in_array($errorNumber, self::CURL_ERROR_NUMBERS, true) ? $errorNumber : null;
    }

    private static function transportCategory(string $message, ?int $curlErrorNumber): string
    {
        $normalizedMessage = strtolower($message);

        if (in_array($curlErrorNumber, [5, 6], true) || preg_match('/could not resolve|couldn.t resolve|name or service not known|temporary failure in name resolution|getaddrinfo failed|no such host/', $normalizedMessage) === 1) {
            return 'dns_resolution_failure';
        }

        if ($curlErrorNumber === 28 || preg_match('/timed out|timeout|time-out/', $normalizedMessage) === 1) {
            return 'connection_timeout';
        }

        if (in_array($curlErrorNumber, [51, 58, 60, 77, 83, 90, 91, 98], true)
            || preg_match('/certificate verify failed|certificate problem|peer certificate|unable to get local issuer|certificate status/', $normalizedMessage) === 1) {
            return 'tls_certificate_failure';
        }

        if ($curlErrorNumber === 35 || preg_match('/ssl connect error|tls handshake|ssl handshake/', $normalizedMessage) === 1) {
            return 'tls_handshake_failure';
        }

        if (preg_match('/connection refused|actively refused/', $normalizedMessage) === 1) {
            return 'connection_refused';
        }

        if (preg_match('/connection reset|reset by peer|recv failure.*reset/', $normalizedMessage) === 1) {
            return 'connection_reset';
        }

        if ($curlErrorNumber === 7) {
            return 'connection_failure';
        }

        if ($curlErrorNumber === 55) {
            return 'transport_send_failure';
        }

        if ($curlErrorNumber === 56) {
            return 'transport_receive_failure';
        }

        return 'other_transport_failure';
    }
}
