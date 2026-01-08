<?php
// login_cert.php
error_reporting(E_ALL); ini_set('display_errors', 0);
$RUOLO = "administrator";

echo '<html><head><style>body{font-family:sans-serif;padding:40px;text-align:center}</style></head><body>';

// 1. Apache ci ha già garantito che il certificato è valido. Prendiamo il nome.
$client_cn = $_SERVER['SSL_CLIENT_S_DN_CN'] ?? null;

if (!$client_cn) {
    die("<h1 style='color:red'>❌ Errore SSL</h1><p>Certificato non fornito.</p><a href='index.html'>Home</a>");
}

// 2. Controllo su LDAP
$ds = ldap_connect("ldap://ldap-host:389");
ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

if ($ds && ldap_bind($ds, "cn=admin,dc=di,dc=unito,dc=it", "secret")) {
    $search = ldap_search($ds, "dc=di,dc=unito,dc=it", "(cn=$client_cn)", ["cn","employeetype"]);
    $info = ldap_get_entries($ds, $search);

    if ($info["count"] > 0) {
        $role = $info[0]['employeetype'][0] ?? 'none';
        if($role === $RUOLO) {
            echo "<h1 style='color:green'>✅ Accesso Certificato OK</h1>";
            echo "<p>Identità verificata: <b>$client_cn</b></p>";
            echo "<span style='background:blue;color:white;padding:5px 10px;border-radius:10px'>$role</span>";
        } else {
            echo "<h1 style='color:orange'>⛔ Ruolo insufficiente</h1>";
        }
    } else {
        echo "<h1 style='color:red'>❌ Utente Sconosciuto</h1>";
        echo "<p>Il certificato è valido, ma non sei nel database.</p>";
    }
}
echo "<br><br><a href='index.html'>Torna alla Home</a></body></html>";
?>