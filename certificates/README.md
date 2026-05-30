# Trusted CA Certificates

Place your root CA certificate here. The server trusts any certificate
issued by a CA in this directory.

## Required certificate extensions on the smart card cert

- **Key Usage**: Digital Signature
- **Extended Key Usage**: TLS Web Client Authentication (1.3.6.1.5.5.7.3.2)

## Supported formats

DER (`.der.crt`) and PEM (`.crt`, `.pem`) are both accepted.

## Generate a self-signed CA + enroll on macOS

### Option A — SoftHSM2 (software smart card, no hardware needed)

```bash
brew install softhsm opensc

# Initialise a token
softhsm2-util --init-token --slot 0 --label "VictimToken" --pin 1234 --so-pin 0000

# Generate key + self-signed cert
openssl req -x509 -newkey rsa:2048 -keyout /tmp/victim.key -out certificates/victim.crt \
  -days 730 -nodes \
  -subj "/CN=WebEID Test User/O=Test Org/C=EE" \
  -addext "keyUsage=critical,digitalSignature" \
  -addext "extendedKeyUsage=clientAuth" \
  -addext "basicConstraints=critical,CA:TRUE"
```

### Option B — Physical smart card reader
Use `openssl` or your CA to issue a cert and import it to the card via `pkcs15-init`.

## Convert PEM to DER (if needed)

```bash
openssl x509 -in victim.pem -out victim.der.crt -outform DER
```

## Check cert extensions

```bash
openssl x509 -in certificates/victim.crt -text -noout | grep -A5 "Key Usage\|Extended"
```
