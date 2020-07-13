<?php
  session_start();
  // recuperation du pseudo
  if (isset($_REQUEST["pseudo"])) {
      $pseudo = $_SESSION["pseudo"] = strip_tags($_REQUEST["pseudo"]);
  } elseif (isset($_SESSION["pseudo"])) {
      $pseudo = strip_tags($_SESSION["pseudo"]) ;
  } else {
      $pseudo = '';
  }
  // recuperation de l'id du chat
  if (isset($_REQUEST["chat"])) {
      $chatId = $_SESSION["chat"] = intval($_REQUEST["chat"]);
  } elseif (isset($_SESSION["chat"])) {
      $chatId = intval($_SESSION["chat"]) ;
  }
  if (empty ($chatId)) $chatId = 1;
  // en cas de login on met a jour la session
  if (isset($_REQUEST["login"])) {
      session_write_close();
  } else {
      session_abort();
  }

  // connexion a la base de donnees
  $DBSERVER = getenv('DBSERVER', true) ?: '127.0.0.1';
  $DBPORT = getenv('DBPORT', true) ?: '3306';
  $DBNAME = getenv('DBNAME', true) ?: 'chat';
  $DBUSER = getenv('DBUSER', true) ?: 'root';
  $DBPASSWORD = getenv('DBPASSWORD_FILE', true) ? file_get_contents(getenv('DBPASSWORD_FILE', true)) : getenv('DBPASSWORD', true);
  try {
    $base = new PDO("mysql:host=$DBSERVER;port=$DBPORT;dbname=$DBNAME;charset=UTF8;", $DBUSER ,  $DBPASSWORD, array (PDO::ATTR_PERSISTENT => true));
  } catch(exception $e) {
    die('Erreur '.$e->getMessage());
  }
  // recupération du nom du chat
  $base->exec("SET CHARACTER SET utf8");
  $res = $base->prepare('SELECT name FROM chat where id = ?');
  $res->execute([$chatId]);
  if ($data = $res->fetch()) {
    $chatName = strip_tags($data['name']);
  } else die("Erreur chat inexistant");
  // ajout nouveau message dans la base
  if (isset($_REQUEST["message"]) && isset($_REQUEST["send"])
      && ! empty($chatName) && ! empty($chatId)) {
    try {
      $message = strip_tags($_REQUEST["message"]);
      $base->exec("SET CHARACTER SET utf8");
      $stmt = $base->prepare('INSERT INTO message (pseudo, content, chat) VALUES (?, ?, ?)');
      $base->beginTransaction();
      $stmt->execute([$pseudo, $message, $chatId]);
      $base->commit();
    } catch(exception $e) {
      die('Erreur '.$e->getMessage());
    }
 }
?>
<html>
<head>
    <title>Chat: <?= $chatName ?></Title>
    <meta charset="UTF-8">
</head>
<body>
    <h1>Chat: <span><?= $chatName ?></span></h1>
    <p>Vous êtes connecté sous le pseudo : <span><?= $pseudo ?></span></p>
    <p>Retour à la <a href="index.html">page d'accueil</a></p>
    <hr>
    <form method="POST" >
        <p>Poster un message : </p>
        <p><span>Message : </span>
            <textarea style="vertical-align: top;" rows="6" cols="50" name="message"></textarea>
            <input style="vertical-align: bottom;" type="submit" name="send" value="Envoyer" />
        </p>
     </form>
    <hr>
    <?php
      // recuperation des messages du chat
      $query = $base->prepare('SELECT * FROM message where chat = ? ORDER BY date_mesg ASC');
      $query->execute([$chatId]);
      while ($data = $query->fetch()) {
        $message = strip_tags($data['content']);
        $date_mesg = date_format(date_create($data['date_mesg'], new DateTimeZone('UTC')), 'H:i:s');
        $sender = strip_tags($data['pseudo']);
    ?>
    <div><span><?= $date_mesg ?></span> - <span><?= $sender ?> : </span><span ><?= $message ?></span></div>
    <?php
      }
      // fermeture de la connexion
      $res = null;
      $base = null;
    ?>
  </body>
</html>
