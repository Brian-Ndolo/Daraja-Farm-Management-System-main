<?php
session_start();
$con=mysqli_connect("localhost","root","","fms");
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}

if(isset($_POST['adsub'])){
    $username = trim($_POST['username1']);
    $password = $_POST['password2'];

    if(empty($username) || empty($password)){
        echo("<script>alert('Please provide both username and password!');
              window.location.href = 'index.php';</script>");
        exit();
    }

    $stmt = $con->prepare("SELECT username, password FROM admintb WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result && $row = $result->fetch_assoc()){
        if(password_verify($password, $row['password']) || $password === $row['password']){
            $_SESSION['username'] = $username;
            $_SESSION['is_admin'] = 1;
            $stmt->close();
            header("Location:admin-panel1.php");
            exit();
        }
    }
    $stmt->close();
    echo("<script>alert('Invalid Username or Password. Try Again!');
              window.location.href = 'login1.php';</script>");
}

function display_emps()
{
    global $con;
    $stmt = $con->prepare("SELECT name FROM emptb");
    $stmt->execute();
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()){
        $name = htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');
        echo '<option value="' . $name . '">' . $name . '</option>';
    }
    $stmt->close();
}

if(isset($_POST['emp_sub'])){
    $name = trim($_POST['name']);
    if(!empty($name)){
        $stmt = $con->prepare("INSERT INTO emptb (name) VALUES (?)");
        $stmt->bind_param("s", $name);
        $result = $stmt->execute();
        $stmt->close();
        if($result){
            header("Location:addemp.php");
            exit();
        }
    }
    header("Location:addemp.php");
}

$con->close();
?>