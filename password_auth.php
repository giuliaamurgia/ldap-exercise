<?php
/**
 * WEB APP 1: PASSWORD AUTHENTICATION
 * 
 * Implements:
 * - Objective 1: Username/password authentication via LDAP
 * - Objective 3: Role-based authorization (employeeType = administrator)
 * 
 * Port: 443 (HTTPS)
 * No SSL client certificate is required
 */

// Read the user's credentials
$username = $_POST['name'] ?? '';
$password = $_POST['password'] ?? '';
$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$RUOLO_RICHIESTO = "administrator";

// Render the HTML header
echo '<html><head><title>Password Authentication</title>';
echo '<style>.box{border:1px solid #ccc;padding:20px;margin:20px;border-radius:8px;} h2{color:#333;}</style></head><body>';
echo '<h1>Web App 1: Password Authentication</h1><div class="box">';

// Validate the input
if (!$username || !$password) {
    die("<h2 style='color:red'>Error</h2><p>Username and password are required.</p><a href='index.html'>Back to Home</a></div></body></html>");
}

// Connect to LDAP
$ldap_host = getenv('LDAP_HOST') ?: 'localhost';
$conn = ldap_connect($ldap_host, 3890) or die("LDAP connection error");
ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);

// Bind as the administrator to search for the user
if (!ldap_bind($conn, "cn=admin,dc=di,dc=unito,dc=it", "secret")) {
    die("LDAP administrator bind failed");
}

/**
 * OBJECTIVE 1: AUTHENTICATION
 * Find the user by UID, then bind with the supplied credentials
 */
$filter_username = ldap_escape($username, '', LDAP_ESCAPE_FILTER);
$search = ldap_search($conn, "dc=di,dc=unito,dc=it", "(uid=$filter_username)", ["dn", "cn", "employeetype", "mail"]);
$info = ldap_get_entries($conn, $search);

if ($info["count"] == 0) {
    echo "<h2 style='color:red'>User Not Found</h2>";
    echo "<p>Username <b>" . $escape($username) . "</b> does not exist in the LDAP database.</p>";
    echo "<a href='index.html'>Back to Home</a></div></body></html>";
    exit;
}

// Bind as the user to verify the password
$user_dn = $info[0]['dn'];
if (!@ldap_bind($conn, $user_dn, $password)) {
    echo "<h2 style='color:red'>Incorrect Password</h2>";
    echo "<p>The provided credentials are invalid.</p>";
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

// Authentication and authorization succeeded
echo "<h2 style='color:green'>✓ Access Granted</h2>";
echo "<p><b>Welcome, " . $escape($info[0]['cn'][0]) . "!</b></p>";
echo "<hr>";
echo "<h3>User Information</h3>";
echo "<p><b>DN:</b> " . $escape($info[0]['dn']) . "</p>";
echo "<p><b>Common Name:</b> " . $escape($info[0]['cn'][0]) . "</p>";
echo "<p><b>Email:</b> " . $escape($info[0]['mail'][0] ?? 'N/A') . "</p>";
echo "<p><b>Role:</b> <span style='color:green'>" . $escape($role) . "</span></p>";
echo "<br><a href='index.html'>Back to Home</a>";

ldap_close($conn);
echo "</div></body></html>";
?>
