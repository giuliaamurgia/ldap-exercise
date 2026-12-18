<?php
/**
 * WEB APP 2: SSL CLIENT CERTIFICATE AUTHENTICATION
 * 
 * Implements:
 * - Objective 2: SSL client certificate authentication
 * - Objective 3: Role-based authorization (employeeType = administrator)
 * 
 * Port: 8443 (HTTPS with SSLVerifyClient require)
 * A client certificate is required
 */

$RUOLO_RICHIESTO = "administrator";
$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

// Render the HTML header
echo '<html><head><title>SSL Authentication</title>';
echo '<style>.box{border:1px solid #ccc;padding:20px;margin:20px;border-radius:8px;} h2{color:#333;}</style></head><body>';
echo '<h1>Web App 2: SSL Certificate Authentication</h1><div class="box">';

/**
 * OBJECTIVE 2: SSL CLIENT CERTIFICATE AUTHENTICATION
 * Apache with SSLVerifyClient require has already verified that:
 * 1. The certificate is signed by the trusted CA
 * 2. The certificate has not expired
 * 3. The certificate signature is valid
 * 
 * Extract the certificate's Common Name (CN)
 */
$client_cn = $_SERVER['SSL_CLIENT_S_DN_CN'] ?? null;

if (!$client_cn) {
    die("<h2 style='color:red'>Error: No Certificate Provided</h2>
        <p>This application requires a valid client certificate.</p>
        <p>Make sure you have imported <b>user.p12</b> into your browser (password: prova).</p>
        <a href='index.html'>Back to Home</a></div></body></html>");
}

// Connect to LDAP
$ldap_host = getenv('LDAP_HOST') ?: 'localhost';
$conn = ldap_connect($ldap_host, 3890) or die("LDAP connection error");
ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);

// Bind as the administrator
if (!ldap_bind($conn, "cn=admin,dc=di,dc=unito,dc=it", "secret")) {
    die("LDAP administrator bind failed");
}

/**
 * IDENTITY VERIFICATION
 * Find an LDAP user with the same CN as the certificate
 */
$filter_cn = ldap_escape($client_cn, '', LDAP_ESCAPE_FILTER);
$search = ldap_search($conn, "dc=di,dc=unito,dc=it", "(cn=$filter_cn)", ["dn", "cn", "employeetype", "mail"]);
$info = ldap_get_entries($conn, $search);

if ($info["count"] == 0) {
    echo "<h2 style='color:red'>Unknown User</h2>";
    echo "<p>The certificate is valid, but CN <b>" . $escape($client_cn) . "</b> is not registered in LDAP.</p>";
    echo "<a href='index.html'>Back to Home</a></div></body></html>";
    exit;
}

/**
 * CN MATCH VERIFICATION
 * Compare the certificate CN with the CN in the LDAP entry
 */
$ldap_cn = $info[0]['cn'][0];
if ($ldap_cn !== $client_cn) {
    echo "<h2 style='color:red'>Error: CN Mismatch</h2>";
    echo "<p>Certificate CN: <b>" . $escape($client_cn) . "</b></p>";
    echo "<p>LDAP CN: <b>" . $escape($ldap_cn) . "</b></p>";
    echo "<a href='index.html'>Back to Home</a></div></body></html>";
    exit;
}

/**
 * OBJECTIVE 3: ROLE-BASED AUTHORIZATION
 * Verify that the user has the "administrator" role
 */
$role = $info[0]['employeetype'][0] ?? 'nessuno';

if ($role !== $RUOLO_RICHIESTO) {
    echo "<h2 style='color:orange'>Access Denied - Insufficient Role</h2>";
    echo "<p>Your role: <b>" . $escape($role) . "</b></p>";
    echo "<p>Required role: <b>" . $escape($RUOLO_RICHIESTO) . "</b></p>";
    echo "<a href='index.html'>Back to Home</a></div></body></html>";
    exit;
}

// SSL authentication and authorization succeeded
echo "<h2 style='color:green'>✓ Access Granted (SSL Client Certificate)</h2>";
echo "<p><b>Identity verified using SSL client certificate</b></p>";
echo "<hr>";
echo "<h3>Certificate Information</h3>";
echo "<p><b>Common Name (CN):</b> " . $escape($client_cn) . "</p>";
echo "<p><b>Issuer:</b> " . $escape($_SERVER['SSL_CLIENT_I_DN'] ?? 'N/A') . "</p>";
echo "<hr>";
echo "<h3>LDAP User Information</h3>";
echo "<p><b>DN:</b> " . $escape($info[0]['dn']) . "</p>";
echo "<p><b>Common Name:</b> " . $escape($info[0]['cn'][0]) . "</p>";
echo "<p><b>Email:</b> " . $escape($info[0]['mail'][0] ?? 'N/A') . "</p>";
echo "<p><b>Role:</b> <span style='color:green'>" . $escape($role) . "</span></p>";
echo "<br><a href='index.html'>Back to Home</a>";

ldap_close($conn);
echo "</div></body></html>";
?>
