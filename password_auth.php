<?php
// auth_pass.php
error_reporting(E_ALL); ini_set('display_errors', 0);
$user = $_GET['name'] ?? '';
$pass = $_GET['password'] ?? '';
$RUOLO = "administrator";

echo '<html><head><style>body{font-family:sans-serif;padding:40px;text-align:center}</style></head><body>';

if(!$user || !$pass) die("Dati mancanti. <a href='form.html'>Riprova</a>");

$ds = ldap_connect("ldap://ldap-host:389");
ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

if ($ds && ldap_bind($ds, "cn=admin,dc=di,dc=unito,dc=it", "secret")) {
    $search = ldap_search($ds, "dc=di,dc=unito,dc=it", "(uid=$user)", ["dn","cn","employeetype"]);
    $info = ldap_get_entries($ds, $search);

    if ($info["count"] > 0 && @ldap_bind($ds, $info[0]['dn'], $pass)) {
        $role = $info[0]['employeetype'][0] ?? 'none';
        if($role === $RUOLO) {
            echo "<h1 style='color:green'>✅ Accesso Password OK</h1>";
            echo "<p>Benvenuto Admin <b>".$info[0]['cn'][0]."</b></p>";
        } else {
            echo "<h1 style='color:orange'>⛔ Ruolo insufficiente</h1>";
        }
    } else {
        echo "<h1 style='color:red'>❌ Credenziali Errate</h1>";
    }
} else {
    echo "Errore Server.";
}
echo "<br><a href='index.html'>Torna alla Home</a></body></html>";
?>