<?php
/**
 * WEB APP 2: AUTENTICAZIONE CON CERTIFICATO SSL CLIENT
 * 
 * Implementa:
 * - Obiettivo 2: SSL Client Certificate authentication
 * - Obiettivo 3: Role-based authorization (employeeType = administrator)
 * 
 * Porta: 8443 (HTTPS con SSLVerifyClient require)
 * Certificato SSL obbligatorio
 */

$RUOLO_RICHIESTO = "administrator";

// Header HTML
echo '<html><head><title>Autenticazione SSL</title>';
echo '<style>.box{border:1px solid #ccc;padding:20px;margin:20px;border-radius:8px;} h2{color:#333;}</style></head><body>';
echo '<h1>Web App 2: Autenticazione Certificato SSL</h1><div class="box">';

/**
 * OBIETTIVO 2: AUTENTICAZIONE SSL CLIENT CERTIFICATE
 * Apache con SSLVerifyClient require ha già verificato:
 * 1. Il certificato è firmato dalla nostra CA
 * 2. Il certificato non è scaduto
 * 3. La firma è valida
 * 
 * Ora estraiamo il Common Name (CN) dal certificato
 */
$client_cn = $_SERVER['SSL_CLIENT_S_DN_CN'] ?? null;

if (!$client_cn) {
    die("<h2 style='color:red'>Errore: Certificato Non Fornito</h2>
        <p>Questa applicazione richiede un certificato client valido.</p>
        <p>Assicurati di aver importato <b>user.p12</b> nel browser (password: prova).</p>
        <a href='index.html'>Torna alla Home</a></div></body></html>");
}

// Connessione LDAP
$ldap_host = getenv('LDAP_HOST') ?: 'localhost';
$conn = ldap_connect($ldap_host, 389) or die("Errore connessione LDAP");
ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);

// Bind amministrativo
if (!ldap_bind($conn, "cn=admin,dc=di,dc=unito,dc=it", "secret")) {
    die("Errore bind amministrativo");
}

/**
 * VERIFICA IDENTITÀ
 * Cerchiamo in LDAP un utente con lo stesso CN del certificato
 */
$search = ldap_search($conn, "dc=di,dc=unito,dc=it", "(cn=$client_cn)", ["dn", "cn", "employeetype", "mail"]);
$info = ldap_get_entries($conn, $search);

if ($info["count"] == 0) {
    echo "<h2 style='color:red'>Utente Sconosciuto</h2>";
    echo "<p>Il certificato è valido ma il CN <b>$client_cn</b> non è registrato in LDAP.</p>";
    echo "<a href='index.html'>Torna alla Home</a></div></body></html>";
    exit;
}

/**
 * VERIFICA CORRISPONDENZA CN
 *  confrontare il CN del certificato con il CN nell'entry LDAP
 */
$ldap_cn = $info[0]['cn'][0];
if ($ldap_cn !== $client_cn) {
    echo "<h2 style='color:red'>Errore: CN Non Corrispondente</h2>";
    echo "<p>CN certificato: <b>$client_cn</b></p>";
    echo "<p>CN LDAP: <b>$ldap_cn</b></p>";
    echo "<a href='index.html'>Torna alla Home</a></div></body></html>";
    exit;
}

/**
 * OBIETTIVO 3: AUTORIZZAZIONE BASATA SU RUOLO
 * Verifica che l'utente abbia il ruolo "administrator"
 */
$role = $info[0]['employeetype'][0] ?? 'nessuno';

if ($role !== $RUOLO_RICHIESTO) {
    echo "<h2 style='color:orange'>Accesso Negato - Ruolo Insufficiente</h2>";
    echo "<p>Il tuo ruolo: <b>$role</b></p>";
    echo "<p>Ruolo richiesto: <b>$RUOLO_RICHIESTO</b></p>";
    echo "<a href='index.html'>Torna alla Home</a></div></body></html>";
    exit;
}

// SUCCESSO: Autenticazione SSL e autorizzazione completate
echo "<h2 style='color:green'>✓ Accesso Consentito (SSL Client Certificate)</h2>";
echo "<p><b>Identità verificata tramite certificato SSL</b></p>";
echo "<hr>";
echo "<h3>Informazioni Certificato</h3>";
echo "<p><b>Common Name (CN):</b> $client_cn</p>";
echo "<p><b>Issuer:</b> " . ($_SERVER['SSL_CLIENT_I_DN'] ?? 'N/A') . "</p>";
echo "<hr>";
echo "<h3>Informazioni Utente LDAP</h3>";
echo "<p><b>DN:</b> " . $info[0]['dn'] . "</p>";
echo "<p><b>Common Name:</b> " . $info[0]['cn'][0] . "</p>";
echo "<p><b>Email:</b> " . ($info[0]['mail'][0] ?? 'N/A') . "</p>";
echo "<p><b>Ruolo:</b> <span style='color:green'>$role</span></p>";
echo "<br><a href='index.html'>Torna alla Home</a>";

ldap_close($conn);
echo "</div></body></html>";
?>
