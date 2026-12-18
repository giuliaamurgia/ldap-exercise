<?php
/**
 * WEB APP 1: PASSWORD AUTHENTICATION
 * 
 * Implements:
 * - Objective 1: Username/password authentication via LDAP
 * - Objective 3: Role-based authorization (employeeType = administrator)
 * 
 * Port: 80 (HTTP)
 * No SSL client certificate is required
 */

// Read the user's credentials
$username = $_GET['name'] ?? '';
$password = $_GET['password'] ?? '';
$RUOLO_RICHIESTO = "administrator";

// Render the HTML header
echo '<html><head><title>Autenticazione Password</title>';
echo '<style>.box{border:1px solid #ccc;padding:20px;margin:20px;border-radius:8px;} h2{color:#333;}</style></head><body>';
echo '<h1>Web App 1: Autenticazione Password</h1><div class="box">';

// Validate the input
if (!$username || !$password) {
    die("<h2 style='color:red'>Errore</h2><p>Username e password sono obbligatori.</p><a href='index.html'>Torna alla Home</a></div></body></html>");
}

// Connect to LDAP
$ldap_host = getenv('LDAP_HOST') ?: 'localhost';
$conn = ldap_connect($ldap_host, 389) or die("Errore connessione LDAP");
ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);

// Bind as the administrator to search for the user
if (!ldap_bind($conn, "cn=admin,dc=di,dc=unito,dc=it", "secret")) {
    die("Errore bind amministrativo");
}

/**
 * OBJECTIVE 1: AUTHENTICATION
 * Find the user by UID, then bind with the supplied credentials
 */
$search = ldap_search($conn, "dc=di,dc=unito,dc=it", "(uid=$username)", ["dn", "cn", "employeetype", "mail"]);
$info = ldap_get_entries($conn, $search);

if ($info["count"] == 0) {
    echo "<h2 style='color:red'>Utente Non Trovato</h2>";
    echo "<p>Username <b>$username</b> non esiste nel database LDAP.</p>";
    echo "<a href='index.html'>Torna alla Home</a></div></body></html>";
    exit;
}

// Bind as the user to verify the password
$user_dn = $info[0]['dn'];
if (!@ldap_bind($conn, $user_dn, $password)) {
    echo "<h2 style='color:red'>Password Errata</h2>";
    echo "<p>Le credenziali fornite non sono valide.</p>";
    echo "<a href='index.html'>Torna alla Home</a></div></body></html>";
    exit;
}

/**
 * OBJECTIVE 3: ROLE-BASED AUTHORIZATION
 * Verify that the user has the "administrator" role
 */
$role = $info[0]['employeetype'][0] ?? 'nessuno';

if ($role !== $RUOLO_RICHIESTO) {
    echo "<h2 style='color:orange'>Accesso Negato - Ruolo Insufficiente</h2>";
    echo "<p>Il tuo ruolo: <b>$role</b></p>";
    echo "<p>Ruolo richiesto: <b>$RUOLO_RICHIESTO</b></p>";
    echo "<a href='index.html'>Torna alla Home</a></div></body></html>";
    exit;
}

// Authentication and authorization succeeded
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
