<!DOCTYPE html>
<html lang="it">
<head>
    <title>Area Riservata (SSL + Ruoli)</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background: #eee; margin: 0;}
        .card { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); text-align: center; max-width: 500px; width: 90%; }
        h1 { color: #333; margin-top: 0; }
        .success { color: #2ecc71; }
        .error { color: #e74c3c; }
        .badge { 
            background-color: #667eea; color: white; padding: 5px 10px; 
            border-radius: 15px; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px;
            display: inline-block; margin-bottom: 15px;
        }
        .info-box { background: #f9f9f9; padding: 15px; border-left: 4px solid #667eea; text-align: left; margin-top: 20px; }
    </style>
</head>
<body>
<div class="card">
    <?php
    error_reporting(E_ALL); ini_set('display_errors', 1);

    // CONFIGURAZIONE RUOLO RICHIESTO
    $RUOLO_RICHIESTO = "administrator";

    // 1. AUTENTICAZIONE (Chi sei?)
    // Apache ci passa il nome estratto dal certificato
    $client_cn = $_SERVER['SSL_CLIENT_S_DN_CN'] ?? null;

    if (!$client_cn) {
        echo "<h1 class='error'>⛔ Accesso Negato</h1>";
        echo "<p>Certificato SSL mancante. Identificazione fallita.</p>";
        exit;
    }

    echo "<p>Certificato rilevato: <b>$client_cn</b></p>";

    // 2. CONNESSIONE LDAP
    // Nota: 'ldap-host' è il nome del container LDAP visto da Docker
    $ds = ldap_connect("ldap://ldap-host:389");
    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

    if ($ds) {
        // Bind amministrativo per leggere i dati dell'utente
        $r = ldap_bind($ds, "cn=admin,dc=di,dc=unito,dc=it", "secret");

        if ($r) {
            // 3. RECUPERO DATI E RUOLO
            // Cerchiamo l'utente con questo CN e chiediamo anche l'attributo 'employeeType'
            $filter = "(cn=$client_cn)";
            $search = ldap_search($ds, "dc=di,dc=unito,dc=it", $filter, ["dn", "cn", "mail", "employeetype"]);
            $info = ldap_get_entries($ds, $search);

            if ($info["count"] > 0) {
                $entry = $info[0];
                
                // Recupera il ruolo (se esiste)
                // Attenzione: PHP restituisce i nomi degli attributi in minuscolo!
                $userRole = $entry["employeetype"][0] ?? 'nessuno';

                // 4. AUTORIZZAZIONE (Puoi entrare?)
                if ($userRole === $RUOLO_RICHIESTO) {
                    // SUCCESSO TOTALE
                    echo "<div class='badge'>Ruolo: $userRole</div>";
                    echo "<h1 class='success'>✅ Accesso Consentito</h1>";
                    echo "<p>Benvenuta nell'area protetta, <b>" . $entry['cn'][0] . "</b>.</p>";
                    
                    echo "<div class='info-box'>";
                    echo "<b>Email:</b> " . ($entry['mail'][0] ?? 'N/A') . "<br>";
                    echo "<b>DN:</b> <small>" . $entry['dn'] . "</small>";
                    echo "</div>";

                } else {
                    // UTENTE ESISTE, MA RUOLO SBAGLIATO
                    echo "<h1 class='error'>⛔ Permessi Insufficienti</h1>";
                    echo "<p>Identità confermata, ma non hai il ruolo necessario.</p>";
                    echo "<p>Il tuo ruolo: <b>$userRole</b> <br> Richiesto: <b>$RUOLO_RICHIESTO</b></p>";
                }

            } else {
                echo "<h1 class='error'>⛔ Utente Sconosciuto</h1>";
                echo "<p>Hai un certificato valido, ma non sei registrato nel database LDAP aziendale.</p>";
            }
        } else {
            echo "<p>Errore interno: Impossibile contattare il database utenti.</p>";
        }
    }
    ?>
</div>
</body>
</html>