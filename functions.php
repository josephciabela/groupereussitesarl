<?php


//Démarrage de la session
session_start();



//include('config/config.php');

// Ce fichier va rassembler l'ensemble des fonctionnalités de notre site web

//$GLOBALS['connexion']->exec("SET NAMES 'utf8'");

function inserer_contact($nom, $tel, $email, $message)
{

    //ETAPE1 Placez le bloc try-catch
    try {
        // If no DB connection configured, skip insertion gracefully
        if (empty($GLOBALS['connexion'])) {
            return false;
        }
        //ETAPE2 Récuperation de la connexion
        $connexion = $GLOBALS['connexion'];

        //ETAPE3 Création de la requette à éxécuter
        $sql = "INSERT INTO contact_messages (nom, tel, email, message, created_at)
        VALUES (?,?,?,?,NOW())";

        //ETAPE4 : Préparation de la requete sql
        $sql = $connexion->prepare($sql);

        //ETAPE5 : Execution de la requette
        $sql->execute([$nom, $tel, $email, $message]);

        //ETAPE6 : Retourner le résultat attendu
        return true;
    } catch (Exception $exception) {
        echo $exception;
        return false;
    }
}

function inserer_questionnaire($client_name, $client_email, $client_phone, $payload = [])
{
    try {
        if (empty($GLOBALS['connexion'])) return false;
        $connexion = $GLOBALS['connexion'];
        $sql = "INSERT INTO questionnaire_submissions (client_name, client_email, client_phone, payload, created_at)
                VALUES (?,?,?,?,NOW())";
        $stmt = $connexion->prepare($sql);
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $stmt->execute([$client_name, $client_email, $client_phone, $json]);
        return true;
    } catch (Exception $e) {
        error_log('Erreur inserer_questionnaire: ' . $e->getMessage());
        return false;
    }
}

//deuxieme FUNCTION
function verification_user($email, $password)
{
    try {

        $connexion = $GLOBALS['connexion'];
        $sql = "SELECT * FROM admin WHERE email = ? AND password = ?";
        $sql = $connexion->prepare($sql);
        $sql->execute([$email, $password]);

        // Nous recuperons toute la ligne de notre requette dans la variable user
        $user = $sql->fetch(); //recuperer

        if ($user) {

            // Nous stockons toutes la ligne de notre requette dans la variable user
            $_SESSION['admin_id'] =  $user['admin_id'];
            $_SESSION['email'] = $user['email'];

            return true;
        }
    } catch (Exception $exception) {
        echo $exception;
        return false;
    }
}


//troisieme FUNCTION
function verification_session()
{

    if (!isset($_SESSION['admin_id']) && !isset($_SESSION['email'])) //si les sessions en questions n'existent pas
    {
        header('Location: login.php');
    }
}

// All email sending removed: this project uses DB-only storage for messages.
