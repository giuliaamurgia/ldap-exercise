<?php
/**
 * MFA.PHP - Multi-Factor Authentication (SSL + Password)
 * 
 * This file handles two-factor authentication in the /ssl/ directory.
 * Apache has already verified the client certificate.
 */

// Read request parameters
$mfa_step = $_GET['step'] ?? '1';
$password = $_GET['password'] ?? '';

// Connect to LDAP
$ldap_host = getenv('LDAP_HOST') ?: 'localhost';
$conn = ldap_connect($ldap_host, "389") or die("Could not connect to server");
ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);

// STEP 1: Display the password form
if ($mfa_step == '1') {
    $client_cn = $_SERVER['SSL_CLIENT_S_DN_CN'] ?? null;
    
    if (!$client_cn) {
        die("Certificato non fornito");
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Multi-Factor Authentication</title>
        <style>
            .box { border: 1px solid #ccc; padding: 20px; margin: 20px auto; border-radius: 8px; max-width: 400px; }
            h2 { color: #333; }
        </style>
    </head>
    <body>
        <h1 style="text-align:center">Autenticazione Multi-Fattore</h1>
        <div class="box">
            <h2 style='color:green'>Certificato Verificato</h2>
            <p>Identità dal certificato: <b><?php echo htmlspecialchars($client_cn); ?></b></p>
            <hr>
            <h3>Step 2: Inserisci la Password</h3>
            <p>Per completare l'autenticazione, inserisci la tua password LDAP.</p>
            <form action="mfa.php" method="get">
                <input type="hidden" name="step" value="2" />
                Password: <input type="password" name="password" required /><br><br>
                <input type="submit" value="Completa Autenticazione" />
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// STEP 2: Verify the password
if ($mfa_step == '2' && $password) {
    $client_cn = $_SERVER['SSL_CLIENT_S_DN_CN'] ?? null;
    
    if (!$client_cn) {
        die("Certificato non fornito");
    }
    
    ldap_bind($conn, "cn=admin,dc=di,dc=unito,dc=it", "secret");
    
    // Find the user by CN
    $result = ldap_search($conn, "dc=di,dc=unito,dc=it", "(cn=$client_cn)");
    $info = ldap_get_entries($conn, $result);
    
    if ($info["count"] == 0) {
        die("Utente non trovato in LDAP");
    }
    
    $entry = $info[0];
    $user_dn = $entry['dn'];
    
    // Verify the password with an LDAP bind
    if (!@ldap_bind($conn, $user_dn, $password)) {
        die("Password errata");
    }
    
    // Re-bind as the administrator to read user data
    ldap_bind($conn, "cn=admin,dc=di,dc=unito,dc=it", "secret");
    $result = ldap_search($conn, "dc=di,dc=unito,dc=it", "(cn=$client_cn)");
    $info = ldap_get_entries($conn, $result);
    $entry = $info[0];
    
    // Check the user's role
    $ldap_role = $entry['employeetype'][0] ?? 'none';
    
    if ($ldap_role !== "administrator") {
        die("Ruolo insufficiente. Richiesto: administrator");
    }
    
    ldap_close($conn);
    ?>
    <html>
    <head>
        <title>Area Riservata MFA</title>
        <style>
            .box { border: 1px solid #ccc; padding: 20px; margin: 20px; border-radius: 8px; }
            h2 { color: #333; }
        </style>
    </head>
    <body>
        <h1>Accesso Consentito (Multi-Fattore)</h1>
        <div class="box">
            <h2>Dati Utente</h2>
            <?php
            echo "dn is: ". $entry["dn"] ."<br>";
            echo "first cn is: ". $entry["cn"][0] ."<br>";
            echo "first email address is: ". ($entry["mail"][0] ?? 'N/A') ."<br>";
            echo "role is: ". $ldap_role ."<br>";
            echo "<br><b style='color:green'>Autenticazione Multi-Fattore Completata</b>";
            ?>
            <br><br>
            <a href="../index.html">Torna alla Home</a>
        </div>
    </body>
    </html>
    <?php
}
?>
