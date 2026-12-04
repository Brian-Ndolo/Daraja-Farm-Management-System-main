<!DOCTYPE html>
<html>
<head>
    <title>User Details</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-beta/css/bootstrap.min.css" integrity="sha384-/Y6pD6FV/Vv2HJnA6t+vslU6fwYXjCFtcEpHbNJ0lyAFsXTsjBbfaDjzALeQsN6M" crossorigin="anonymous">
</head>
<body>
<?php
include("newfunc.php");

if(isset($_POST['user_search_submit'])){
    $contact = trim($_POST['user_contact']);
    if(empty($contact)){
        echo "<script>alert('Please provide a contact number!');
              window.location.href = 'admin-panel1.php#list-doc';</script>";
        exit();
    }

    $stmt = mysqli_prepare($con, "SELECT fname, lname, email, contact FROM userreg WHERE contact = ?");
    mysqli_stmt_bind_param($stmt, "s", $contact);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if(!$row || empty($row['lname']) && empty($row['email']) && empty($row['contact'])){
        echo "<script>alert('No entries found! Please enter valid details');
              window.location.href = 'admin-panel1.php#list-doc';</script>";
        exit();
    }

    $fname = htmlspecialchars($row['fname'], ENT_QUOTES, 'UTF-8');
    $lname = htmlspecialchars($row['lname'], ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8');
    $contact = htmlspecialchars($row['contact'], ENT_QUOTES, 'UTF-8');

    echo "<div class='container-fluid' style='margin-top:50px;'>
        <div class='card'>
        <div class='card-body' style='background-color:#342ac1;color:#ffffff;'>
        <table class='table table-hover'>
          <thead>
            <tr>
              <th scope='col'>First Name</th>
              <th scope='col'>Last Name</th>
              <th scope='col'>Email</th>
              <th scope='col'>Contact</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>$fname</td>
              <td>$lname</td>
              <td>$email</td>
              <td>$contact</td>
            </tr>
          </tbody></table>
        <center><a href='admin-panel1.php' class='btn btn-light'>Back to dashboard</a></div></center></div></div>";
    }
}

mysqli_close($con);
?>
<script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.11.0/umd/popper.min.js" integrity="sha384-b/U6ypiBEHpOf/4+1nzFpr53nxSS+GLCkfwBdFNTxtclqqenISfwAzpKaMNFNmj4" crossorigin="anonymous"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-beta/js/bootstrap.min.js" integrity="sha384-h0AbiXch4ZDo7tp9hKZ4TsHbi047NrKGLO3SEJAg45jXxnGIfYzk4Si90RDIqNm1" crossorigin="anonymous"></script>
</body>
</html>