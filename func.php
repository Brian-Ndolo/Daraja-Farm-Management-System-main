<?php
session_start();
$con=mysqli_connect("localhost","root","","fms");
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}

if(isset($_POST['usersub'])){
    $email = trim($_POST['email']);
    $password = $_POST['password2'];

    if(empty($email) || empty($password)){
        echo("<script>alert('Please provide both email and password!');
              window.location.href = 'index.php';</script>");
        exit();
    }

    $stmt = $con->prepare("SELECT fname, lname, password FROM userreg WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result && $row = $result->fetch_assoc()){
        if(password_verify($password, $row['password']) || $password === $row['password']){
            $_SESSION['username'] = $row['fname'] . " " . $row['lname'];
            $_SESSION['fname'] = $row['fname'];
            $_SESSION['lname'] = $row['lname'];
            $stmt->close();
            header("Location:admin-panel.php");
            exit();
        }
    }
    $stmt->close();
    echo("<script>alert('Invalid Email or Password!');
          window.location.href = 'index.php';</script>");
}

if(isset($_POST['emp_sub'])){
    $emp = trim($_POST['username']);
    $emppassword = $_POST['password'];
    $empemail = trim($_POST['email']);
    $empFees = floatval($_POST['docFees']);

    if(!empty($emp) && !empty($empemail) && $empFees > 0){
        $stmt = $con->prepare("INSERT INTO emptb (username, password, email, salary) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssd", $emp, $emppassword, $empemail, $empFees);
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