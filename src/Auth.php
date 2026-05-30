<?php

use web_eid\web_eid_authtoken_validation_php\authtoken\WebEidAuthToken;
use web_eid\web_eid_authtoken_validation_php\certificate\CertificateData;
use web_eid\web_eid_authtoken_validation_php\certificate\CertificateLoader;
use web_eid\web_eid_authtoken_validation_php\challenge\ChallengeNonceGenerator;
use web_eid\web_eid_authtoken_validation_php\challenge\ChallengeNonceGeneratorBuilder;
use web_eid\web_eid_authtoken_validation_php\challenge\ChallengeNonceStore;
use web_eid\web_eid_authtoken_validation_php\exceptions\ChallengeNonceExpiredException;
use GuzzleHttp\Psr7\Uri;
use web_eid\web_eid_authtoken_validation_php\validator\AuthTokenValidator;
use web_eid\web_eid_authtoken_validation_php\validator\AuthTokenValidatorBuilder;
use phpseclib3\File\X509;

class Auth
{
    private $config;

    public function __construct($config)
    {
        $this->config = $config;
    }

    public function trustedIntermediateCACertificates(): array
    {
        $directory = __DIR__ . "/../certificates/";
        // Accept DER (.der.crt) and PEM (.crt, .pem) formats
        $certs = array_merge(
            glob($directory . "*.der.crt") ?: [],
            glob($directory . "*.crt")     ?: [],
            glob($directory . "*.pem")     ?: []
        );
        $certs = array_unique($certs);

        if (empty($certs)) {
            throw new \RuntimeException(
                "No CA certificates found in $directory — " .
                "place your root CA cert there (e.g. root-ca.der.crt)"
            );
        }

        return CertificateLoader::loadCertificatesFromResources(...$certs);
    }

    public function generator(): ChallengeNonceGenerator
    {
        return (new ChallengeNonceGeneratorBuilder())
            ->withNonceTtl(300)
            ->build();
    }

    public function tokenValidator(): AuthTokenValidator
    {
        $logger = new Logger();

        return (new AuthTokenValidatorBuilder($logger))
            ->withSiteOrigin(new Uri($this->config->get('origin_url')))
            ->withTrustedCertificateAuthorities(...self::trustedIntermediateCACertificates())
            // OCSP disabled — self-signed CA has no OCSP responder
            ->withoutUserCertificateRevocationCheckWithOcsp()
            ->build();
    }

    public function getNonce()
    {
        try {
            header("Content-Type: application/json; charset=utf-8");
            $challengeNonce = $this->generator()->generateAndStoreNonce();
            $responseArr = ["nonce" => $challengeNonce->getBase64EncodedNonce()];
            echo json_encode($responseArr);
        } catch (Exception $e) {
            header("HTTP/1.0 500 Internal Server Error");
            echo "Nonce generation failed";
        }
    }

    private function getPrincipalNameFromCertificate(X509 $userCertificate): string
    {
        $givenName = CertificateData::getSubjectGivenName($userCertificate);
        $surname   = CertificateData::getSubjectSurname($userCertificate);
        if ($givenName && $surname) {
            return $givenName . " " . $surname;
        }
        return CertificateData::getSubjectCN($userCertificate) ?? "Unknown";
    }

    public function validate()
    {
        $headers = array_change_key_case(getallheaders(), CASE_LOWER);

        if (!isset($headers["x-csrf-token"]) || ($headers["x-csrf-token"] != $_SESSION["csrf-token"])) {
            header("HTTP/1.0 405 Method Not Allowed");
            echo "CSRF token missing or invalid";
            return;
        }

        $authToken = file_get_contents("php://input");

        try {
            $challengeNonce = (new ChallengeNonceStore())->getAndRemove();

            try {
                $cert = $this->tokenValidator()->validate(
                    new WebEidAuthToken($authToken),
                    $challengeNonce->getBase64EncodedNonce()
                );

                session_regenerate_id();

                $subjectName = $this->getPrincipalNameFromCertificate($cert);
                $_SESSION["auth-user"] = $subjectName;

                echo json_encode(["sub" => $subjectName]);

            } catch (Exception $e) {
                error_log("[web-eid] Validation error: " . $e->getMessage());
                header("HTTP/1.0 400 Bad Request");
                echo json_encode(["error" => $e->getMessage()]);
            }

        } catch (ChallengeNonceExpiredException $e) {
            header("HTTP/1.0 400 Bad Request");
            echo "Challenge nonce not found or expired";
        }
    }

    public function logout()
    {
        unset($_SESSION["auth-user"]);
        session_regenerate_id();
        header("Location: /");
    }
}
