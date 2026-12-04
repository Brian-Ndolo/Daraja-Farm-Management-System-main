<?php
session_start();
$con=mysqli_connect("localhost","root","","fms");
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}

if(isset($_POST['usersub1'])){
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $gender = trim($_POST['gender']);
    $email = trim($_POST['email']);
    $contact = trim($_POST['contact']);
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];

    if(empty($fname) || empty($lname) || empty($email) || empty($contact) || empty($password)){
        header("Location:error1.php");
        exit();
    }

    if($password !== $cpassword){
        header("Location:error1.php");
        exit();
    }

    $stmt = $con->prepare("INSERT INTO userreg (fname, lname, gender, email, contact, password, cpassword) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt->bind_param("sssssss", $fname, $lname, $gender, $email, $contact, $hashedPassword, $hashedPassword);
    $result = $stmt->execute();

    if($result){
        $_SESSION['username'] = $fname . " " . $lname;
        $_SESSION['fname'] = $fname;
        $_SESSION['lname'] = $lname;
        $_SESSION['gender'] = $gender;
        $_SESSION['contact'] = $contact;
        $_SESSION['email'] = $email;
        $stmt->close();
        header("Location:index1.php");
        exit();
    }
    $stmt->close();
    header("Location:error1.php");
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
    header("Location:error1.php");
}

$con->close();
?>