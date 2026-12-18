<div align="center">

# LDAP // AUTH LAB

**One directory. Three authentication paths.**

Course exercise for **Sicurezza II**, Computer Science (Informatica), University of Turin (UniTO).

A hands-on OpenLDAP and Apache lab for exploring password login, TLS client certificates, role checks, and multi-factor authentication.

![OpenLDAP 2.6.15](https://img.shields.io/badge/OpenLDAP-2.6.15-2563eb?style=flat-square)
![PHP 8.2](https://img.shields.io/badge/PHP-8.2-7c3aed?style=flat-square)
![Docker](https://img.shields.io/badge/Runtime-Docker-0891b2?style=flat-square)
![Local lab](https://img.shields.io/badge/Use-local%20lab-475569?style=flat-square)

</div>

> [!WARNING]
> **Local educational use only.** This project intentionally uses public demo credentials and a locally generated CA. It is not hardened and must not be exposed to public networks or used with real accounts or data.

## The Lab

```mermaid
flowchart LR
    Browser[Browser or curl]
    Web[Apache + PHP<br/>80 / 443 / 9443]
    LDAP[OpenLDAP 2.6.15<br/>389 / 636]
    CA[Local CA + test certificates]

    Browser -->|Password over HTTPS| Web
    Browser -->|Client certificate over HTTPS| Web
    Web -->|LDAP bind and lookup| LDAP
    CA -. signs .-> Web
    CA -. issues .-> Browser
```

| Route | Address | What it demonstrates |
| --- | --- | --- |
| Lab homepage | <http://localhost> | Entry point to all exercises |
| Password login | <https://localhost/password_auth.php> | LDAP UID/password authentication and role authorization |
| Client certificate | <https://localhost:9443/SSL_client_auth.php> | TLS client-certificate identity and role authorization |
| Multi-factor | <https://localhost:9443/ssl/mfa.php> | Client certificate followed by LDAP password verification |

Inside the LDAP container, OpenLDAP listens on `3890` and `6360`; Docker publishes these as local ports `389` and `636`. Apache reaches LDAP over the Docker link on port `3890`.

## Start Here

### Requirements

- Linux, or Windows with WSL2
- Docker Engine running and accessible to your user
- OpenSSL and common shell tools (`bash`, `grep`, `sed`, `base64`)
- Local ports `80`, `443`, `389`, `636`, and `9443` available

The setup script uses GNU `base64 -w 0`, so native macOS is not currently supported without adapting that command.

### Launch

```bash
git clone <REPOSITORY_URL>
cd ldap-exercise
./setup.sh
```

Setup starts `osixia/openldap:2.6.15`, waits for a successful admin bind, imports the demo directory, generates local certificates, then builds and starts Apache. Existing containers named `ldap-lab` or `web-server` must be removed before running setup again.

Generated keys and certificates stay in `certs/`. That directory is excluded from Git; never publish private keys, `.p12` bundles, or generated certificates.

## Test Accounts

| UID | Password | Certificate common name | Role |
| --- | --- | --- | --- |
| `test.admin` | `prova` | `Test Administrator` | `administrator` |
| `test.employee` | `prova` | `Test Employee` | `employee` |

Both accounts should authenticate. Only `test.admin` should pass the administrator role check. The LDAP directory's demo administrator bind uses password `secret`; it is separate from the user passwords above.

## Try the Flows

### 1. Password

Open <https://localhost/password_auth.php> or submit credentials with `curl`:

```bash
curl -k -X POST https://localhost/password_auth.php \
  -d 'name=test.admin' \
  -d 'password=prova'
```

Credentials are sent in the request body, not in the URL. Use `test.employee` to verify that authentication succeeds but administrator authorization is denied.

### 2. Client Certificate

Import the local CA and a client certificate into your browser:

1. Import `certs/ca.crt` as a trusted authority for this lab only.
2. Import `certs/test_administrator.p12` as a personal certificate. Its bundle password is `prova`.
3. Open <https://localhost:9443/SSL_client_auth.php> and select the certificate if prompted.

To test the employee role, import `certs/test_employee.p12` instead. For a terminal check:

```bash
curl -k \
  --cert certs/test_administrator.crt \
  --key certs/test_administrator.key \
  https://localhost:9443/SSL_client_auth.php
```

### 3. Multi-Factor

Open <https://localhost:9443/ssl/mfa.php>, present the administrator certificate, then enter the LDAP user password `prova`.

## Stop the Lab

```bash
./cleanup.sh
```

This stops and removes the `ldap-lab` and `web-server` containers and the `ldap-webserver` image. It leaves generated certificates in `certs/` untouched.

## What's Inside

| File | Purpose |
| --- | --- |
| `setup.sh` | Starts the lab, initializes LDAP, and generates certificates |
| `cleanup.sh` | Removes the containers and web image |
| `setup_ldap.ldif` | Creates the demo people OU and user entries |
| `default-ssl.conf` | Configures password-only HTTPS and required client-certificate HTTPS |
| `password_auth.php` | Looks up a UID, verifies its password, and checks its role |
| `SSL_client_auth.php` | Matches the verified certificate CN to LDAP and checks the role |
| `ssl/mfa.php` | Combines certificate identity with LDAP password verification |

## Security Notes

- Demo credentials are embedded in the project: LDAP administrator password `secret`; demo user passwords and PKCS#12 bundle password `prova`.
- The local CA is trusted only after you import it. Remove that trust after the lab if you no longer need it.
- The `curl` examples use `-k` to skip server-certificate verification. This is for the locally generated certificate only; do not disable TLS verification in real environments.
- The setup uses fixed container names and standard local ports. It is intended for a disposable, isolated environment.
- The application has no production hardening or session management. Do not connect real identities, credentials, or data.
- No license is currently included. Add one before redistributing the project or accepting contributions.