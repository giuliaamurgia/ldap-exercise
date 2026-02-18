<?php
/**
 * WEB APP 1: AUTENTICAZIONE CON PASSWORD
 * 
 * Implementa:
 * - Obiettivo 1: Username/Password authentication via LDAP
 * - Obiettivo 3: Role-based authorization (employeeType = administrator)
 * 
 * Porta: 80 (HTTP)
 * NO certificato SSL richiesto
 */

// Recupero credenziali dall'utente
$username = $_GET['name'] ?? '';
$password = $_GET['password'] ?? '';
$RUOLO_RICHIESTO = "administrator";

// Header HTML
echo '<html><head><title>Autenticazione Password</title>';
echo '<style>.box{border:1px solid #ccc;padding:20px;margin:20px;border-radius:8px;} h2{color:#333;}</style></head><body>';
echo '<h1>Web App 1: Autenticazione Password</h1><div class="box">';

// Validazione input
if (!$username || !$password) {
    die("<h2 style='color:red'>Errore</h2><p>Username e password sono obbligatori.</p><a href='index.html'>Torna alla Home</a></div></body></html>");
}

// Connessione LDAP
$ldap_host = getenv('LDAP_HOST') ?: 'localhost';
$conn = ldap_connect($ldap_host, 389) or die("Errore connessione LDAP");
ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);

// Bind amministrativo per cercare l'utente
if (!ldap_bind($conn, "cn=admin,dc=di,dc=unito,dc=it", "secret")) {
    die("Errore bind amministrativo");
}

/**
 * OBIETTIVO 1: AUTENTICAZIONE
 * Cerchiamo l'utente per UID e poi facciamo bind con le sue credenziali
 */
$search = ldap_search($conn, "dc=di,dc=unito,dc=it", "(uid=$username)", ["dn", "cn", "employeetype", "mail"]);
$info = ldap_get_entries($conn, $search);

if ($info["count"] == 0) {
    echo "<h2 style='color:red'>Utente Non Trovato</h2>";
    echo "<p>Username <b>$username</b> non esiste nel database LDAP.</p>";
    echo "<a href='index.html'>Torna alla Home</a></div></body></html>";
    exit;
}

// Tentiamo il bind con le credenziali dell'utente per verificare la password
$user_dn = $info[0]['dn'];
if (!@ldap_bind($conn, $user_dn, $password)) {
    echo "<h2 style='color:red'>Password Errata</h2>";
    echo "<p>Le credenziali fornite non sono valide.</p>";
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

// SUCCESSO: Autenticazione e autorizzazione completate
echo "<h2 style='color:green'>✓ Accesso Consentito</h2>";
echo "<p><b>Benvenuto, " . $info[0]['cn'][0] . "!</b></p>";
echo "<hr>";
echo "<h3>Informazioni Utente</h3>";
echo "<p><b>DN:</b> " . $info[0]['dn'] . "</p>";
echo "<p><b>Common Name:</b> " . $info[0]['cn'][0] . "</p>";
echo "<p><b>Email:</b> " . ($info[0]['mail'][0] ?? 'N/A') . "</p>";
echo "<p><b>Ruolo:</b> <span style='color:green'>$role</span></p>";
echo "<br><a href='index.html'>Torna alla Home</a>";

ldap_close($conn);
echo "</div></body></html>";
?>
