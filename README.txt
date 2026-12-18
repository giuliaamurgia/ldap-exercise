# LDAP Authentication Lab

Laboratorio di autenticazione LDAP con due Web App separate + bonus Multi-Fattore.

---

## Setup Automatico

```bash
./setup.sh
```

Lo script esegue:
1. Avvia container OpenLDAP (porta 389)
2. Carica organizational unit e utenti in LDAP
3. Assegna ruolo "administrator" all'utente
4. Genera certificati CA, server e client
5. Converte certificato in formato .p12 per browser (password: prova)
6. Carica certificato in LDAP
7. Avvia Apache con SSL (porte 80, 443, 9443)

---

## Accesso

- **Homepage**: http://localhost
- **Web App 1 (Password)**: http://localhost/password_auth.php
- **Web App 2 (SSL Certificate)**: https://localhost:9443/SSL_client_auth.php
- **Bonus (Multi-Factor)**: https://localhost:9443/ssl/mfa.php

---

## Architettura

### Porta 80 (HTTP) - Web App 1: Password Authentication
- **File**: password_auth.php
- **Obiettivi**: 1 (Password auth) + 3 (Role-based authorization)
- **NO certificato richiesto**

### Porta 9443 (HTTPS) - Web App 2: SSL Client Certificate
- **File**: SSL_client_auth.php
- **Obiettivi**: 2 (SSL client auth) + 3 (Role-based authorization)
- **Certificato OBBLIGATORIO** (SSLVerifyClient require)

### Porta 9443 (HTTPS) - Bonus: Multi-Factor Authentication
- **File**: ssl/mfa.php
- **Certificato + Password** (due fattori)
- **Certificato OBBLIGATORIO** + verifica password via LDAP bind

---

## Web App 1: Password Authentication

**Flusso:**
1. Client accede a http://localhost
2. Compila form con username (UID) e password
3. Submit → password_auth.php
4. PHP si connette a LDAP come admin
5. Cerca utente per UID: (uid=USERNAME)
6. Tenta bind LDAP con DN utente e password fornita
7. Se bind fallisce → Credenziali errate
8. Se bind OK → verifica employeeType
9. Se employeeType = "administrator" → Accesso consentito

**Controlli implementati:**
- Username esistente in LDAP
- Password corretta (via LDAP bind)
- Ruolo = administrator

---

## Web App 2: SSL Client Certificate Authentication

**Flusso:**
1. Client accede a https://localhost:9443
2. Apache richiede certificato client (SSLVerifyClient require)
3. Browser mostra popup per selezionare certificato
4. Apache verifica certificato con CA
5. Se valido → passa CN a PHP tramite $_SERVER['SSL_CLIENT_S_DN_CN']
6. PHP cerca in LDAP utente con quel CN: (cn=COMMON_NAME)
7. Verifica che CN certificato = CN LDAP
8. Verifica employeeType = "administrator"
9. Se tutto OK → Accesso consentito

**Controlli implementati:**
- Certificato firmato dalla CA corretta (Apache)
- Certificato non scaduto (Apache)
- CN presente in LDAP
- CN certificato = CN LDAP
- Ruolo = administrator

---

## Bonus: Multi-Factor Authentication

**Flusso:**
1. Client accede a https://localhost:9443/ssl/mfa.php
2. Apache richiede certificato (primo fattore: possesso)
3. PHP verifica CN e mostra form per password
4. Utente inserisce password (secondo fattore: conoscenza)
5. PHP verifica password con LDAP bind
6. Verifica ruolo
7. Se tutto OK → Accesso consentito

**Controlli implementati:**
- Certificato valido (primo fattore)
- Password corretta (secondo fattore)
- Ruolo = administrator

---

## Importare Certificati in Firefox

### 1. Importa CA (obbligatorio)
Impostazioni → Privacy e sicurezza → Certificati → Visualizza certificati
→ Tab "Authorities" → Importa → certs/ca.crt
→ Spunta "Trust this CA to identify websites"

### 2. Importa certificato client
Stessa finestra → Tab "Your Certificates" → Importa → certs/test_administrator.p12
→ Password: **prova**

### 3. Riavvia Firefox

---

## Struttura File

```
password_auth.php          # Web App 1: Password authentication (port 80)
SSL_client_auth.php        # Web App 2: SSL client authentication (port 9443)
ssl/mfa.php                # Bonus: Multi-factor authentication
index.html                 # Homepage with three login forms
default-ssl.conf           # Apache SSL virtual hosts
Dockerfile                 # Apache, PHP, and LDAP container image
setup.sh                   # Automated environment setup
cleanup.sh                 # Stop and remove lab containers
setup_ldap.ldif            # LDAP organizational unit and demo users
certs/
  .gitkeep                # Keep the generated-certificate directory in Git
  ca.crt                  # CA certificate (generated locally)
  ca.key                  # CA private key (generated locally, ignored by Git)
  server.crt              # Server certificate (generated locally)
  server.key              # Server private key (generated locally, ignored by Git)
  test_administrator.p12  # Administrator browser certificate (password: prova)
  test_employee.p12       # Employee browser certificate (password: prova)
```

---

## Test

### Test Web App 1 (Password)
```bash
curl "http://localhost/password_auth.php?name=test.admin&password=prova"
```

### Test Web App 2 (SSL Certificate)
```bash
curl -k --cert certs/test_administrator.crt --key certs/test_administrator.key https://localhost:9443/SSL_client_auth.php
```

### Test Multi-Factor
1. Browser: https://localhost:9443/ssl/mfa.php
2. Seleziona certificato quando richiesto
3. Inserisci password: prova

---

## Credenziali Test

- **Username**: test.admin
- **Password**: prova
- **CN Certificato**: Test Administrator
- **Ruolo**: administrator

---

## Pulizia

```bash
./cleanup.sh
```

Ferma e rimuove tutti i container e le immagini Docker create.

---

## Note Tecniche

- OpenLDAP: osixia/openldap:latest
- Apache: PHP 8.2 con mod_ssl
- LDAP Domain: dc=di,dc=unito,dc=it
- Organizational Unit: ou=people
- TLS: 1.2 e 1.3
- Self-signed certificates (validi 365 giorni)

---

## Troubleshooting

**Problema**: Browser non chiede certificato
**Soluzione**: Verifica di accedere a https://localhost:9443 (non porta 443)

**Problema**: Errore SSL handshake
**Soluzione**: Importa ca.crt in "Authorities" del browser

**Problema**: "Certificato non fornito"
**Soluzione**: Importa user.p12 in "Your Certificates" del browser

**Problema**: "Password errata" in MFA
**Soluzione**: La password di test è "prova" (senza virgolette)

