<?php
/**
 * MFA.PHP - Multi-Factor Authentication (SSL + Password)
 * 
 * This file handles two-factor authentication in the /ssl/ directory.
 * Apache has already verified the client certificate.
 */

// Read request parameters
$mfa_step = $_GET['step'] ?? '1';
$password = $_POST['password'] ?? '';
$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

// Connect to LDAP
$ldap_host = getenv('LDAP_HOST') ?: 'localhost';
$conn = ldap_connect($ldap_host, "3890") or die("Could not connect to server");
ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);

// STEP 1: Display the password form
if ($mfa_step == '1') {
    $client_cn = $_SERVER['SSL_CLIENT_S_DN_CN'] ?? null;
    
    if (!$client_cn) {
        die("No certificate provided");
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
        <h1 style="text-align:center">Multi-Factor Authentication</h1>
        <div class="box">
            <h2 style='color:green'>Certificate Verified</h2>
            <p>Certificate identity: <b><?php echo $escape($client_cn); ?></b></p>
            <hr>
            <h3>Step 2: Enter Your Password</h3>
            <p>To complete authentication, enter your LDAP password.</p>
            <form action="mfa.php?step=2" method="post">
                Password: <input type="password" name="password" required /><br><br>
                <input type="submit" value="Complete Authentication" />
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
        die("No certificate provided");
    }
    
    ldap_bind($conn, "cn=admin,dc=di,dc=unito,dc=it", "secret");
    
    // Find the user by CN
    $filter_cn = ldap_escape($client_cn, '', LDAP_ESCAPE_FILTER);
    $result = ldap_search($conn, "dc=di,dc=unito,dc=it", "(cn=$filter_cn)");
    $info = ldap_get_entries($conn, $result);
    
    if ($info["count"] == 0) {
        die("User not found in LDAP");
    }
    
    $entry = $info[0];
    $user_dn = $entry['dn'];
    
    // Verify the password with an LDAP bind
    if (!@ldap_bind($conn, $user_dn, $password)) {
        die("Incorrect password");
    }
    
    // Re-bind as the administrator to read user data
    ldap_bind($conn, "cn=admin,dc=di,dc=unito,dc=it", "secret");
    $result = ldap_search($conn, "dc=di,dc=unito,dc=it", "(cn=$filter_cn)");
    $info = ldap_get_entries($conn, $result);
    $entry = $info[0];
    
    // Check the user's role
    $ldap_role = $entry['employeetype'][0] ?? 'none';
    
    if ($ldap_role !== "administrator") {
        die("Insufficient role. Required: administrator");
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
        <h1>Access Granted (Multi-Factor Authentication)</h1>
        <div class="box">
            <h2>User Information</h2>
            <?php
            echo "DN: " . $escape($entry["dn"]) . "<br>";
            echo "Common name: " . $escape($entry["cn"][0]) . "<br>";
            echo "Email address: " . $escape($entry["mail"][0] ?? 'N/A') . "<br>";
            echo "Role: " . $escape($ldap_role) . "<br>";
            echo "<br><b style='color:green'>Multi-factor authentication complete</b>";
            ?>
            <br><br>
            <a href="../index.html">Back to Home</a>
        </div>
    </body>
    </html>
    <?php
}
?>
