<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password'])) {
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
           

            $redirect = $user['role'] === 'admin' ? 'registar/dmin_dashboard.php' : 'student_dashboard.php';
            header("Location: $redirect");
            exit;
        }
    }
    $error = "Invalid login credentials.";
}
?>
<!--===============  =======  ===============--> <!--===============  =======  ===============--> <!--===============  =======  ===============--> 
<!DOCTYPE html>
   <html lang="en">
   <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">

      <!--=============== REMIXICONS ===============-->
      <link href="https://cdn.jsdelivr.net/npm/remixicon@3.2.0/fonts/remixicon.css" rel="stylesheet">
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
      <link rel="shortcut icon" type="x-icon" href="logo2.png">
      <!--=============== CSS ===============-->
      <link rel="stylesheet" href="styles.css">

      <title>Student Information System</title>
   </head>
   <style>
   .logo img {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid white;
    margin-right: 10px;
   }
   .logo2 img {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid white;
    margin-right: 10px;
   }
   .content {
            padding: 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: rgb(0, 0, 0);
            position: relative;
        }
        .content::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('img/Logo2.png') no-repeat center center/cover;
            filter: blur(10px);
            opacity: 0.6;
            z-index: -1;
        }

   .container1{
    background-color: #fff;
    border-radius: 30px;
    box-shadow: 0 5px 15px rgba(0, 166, 243, 0.35);
    position: relative;
    overflow: hidden;
    width: 768px;
    max-width: 100%;
    min-height: 480px;
}
.container1 p{
    font-size: 14px;
    line-height: 20px;
    letter-spacing: 0.3px;
    margin: 20px 0;
}

.container1 span{
    font-size: 12px;
}

.container1 a{
    color: #333;
    font-size: 13px;
    text-decoration: none;
    margin: 15px 0 10px;
}

.container1 button{
    color: black;
    font-size: 12px;
    padding: 10px 45px;
    border-radius: 8px;
    font-weight: 600;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    margin-top: 10px;
    cursor: pointer;
}

.container1 button.hidden{
    border-color: #fff;
}

.container1 form{
    background-color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    padding: 0 40px;
    height: 100%;
}

.container1 input{
    background-color: #eee;
    border: none;
    margin: 8px 0;
    padding: 10px 15px;
    font-size: 13px;
    border-radius: 8px;
    width: 100%;
    outline: none;
}

.form-container1{
    position: absolute;
    top: 0;
    height: 100%;
    transition: all 0.6s ease-in-out;
}

.sign-in{
    left: 0;
    width: 50%;
    z-index: 2;
}

.container1.active .sign-in{
    transform: translateX(100%);
}

.sign-up{
    left: 0;
    width: 50%;
    opacity: 0;
    z-index: 1;
}

.container1.active .sign-up{
    transform: translateX(100%);
    opacity: 1;
    z-index: 5;
    animation: move 0.6s;
}

@keyframes move{
    0%, 49.99%{
        opacity: 0;
        z-index: 1;
    }
    50%, 100%{
        opacity: 1;
        z-index: 5;
    }
}

.social-icons{
    margin: 20px 0;
}

.social-icons a{
    border: 1px solid #ccc;
    border-radius: 20%;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    margin: 0 3px;
    width: 40px;
    height: 40px;
}

.toggle-container{
    position: absolute;
    top: 0;
    left: 50%;
    width: 50%;
    height: 100%;
    overflow: hidden;
    transition: all 0.6s ease-in-out;
    border-radius: 150px 0 0 100px;
    z-index: 1000;
}

.container1.active .toggle-container{
    transform: translateX(-100%);
    border-radius: 0 150px 100px 0;
}

.toggle{
    height: 100%;
    color: black;
    position: relative;
    left: -100%;
    height: 100%;
    width: 200%;
    transform: translateX(0);
    transition: all 0.6s ease-in-out;
}

.container1.active .toggle{
    transform: translateX(50%);
}

.toggle-panel{
    position: absolute;
    width: 50%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    padding: 0 30px;
    text-align: center;
    top: 0;
    transform: translateX(0);
    transition: all 0.6s ease-in-out;
}
.fontdesk{
   margin-top: 10px;
   font-size: smaller;
   font-family:'Times New Roman', Times, serif
}

.toggle-left{
    transform: translateX(-200%);
}

.container1.active .toggle-left{
    transform: translateX(0);
}

.toggle-right{
    right: 0;
    transform: translateX(0);
}

.container1active .toggle-right{
    transform: translateX(200%);
}
</style>

   <body>
      <!--=============== HEADER ===============-->
<div class="nav__toggle" id="nav-toggle">
                  <i class="ri-menu-line nav__burger"></i>
                  <i class="ri-close-line nav__close"></i>
</div>

<script>
const showMenu = (toggleId, navId) =>{
   const toggle = document.getElementById(toggleId),
         nav = document.getElementById(navId)

   toggle.addEventListener('click', () =>{
       // Add show-menu class to nav menu
       nav.classList.toggle('show-menu')

       // Add show-icon to show and hide the menu icon
       toggle.classList.toggle('show-icon')
   })
}
</script>
<!--===============  =======  ===============--> <!--===============  Sign UP  ===============--> <!--===============  =======  ===============--> 
     
      <div class="content">
        <div class="content-box">

         <div class="container1" id="container1">

            <div class="form-container1 sign-up">

                <form action="registercon.php" method="POST">
                <h1>Sign UP</h1><br>

                <span>ID Number</span>
                <input type="number" name="student_id" required placeholder="ID Number">
                <span>Username</span>
                <input type="text" name="username" required placeholder="Username">
                
                <span>Password</span>
                <input type="password" name="password" required placeholder="Password">


                <span>Select Role</span>
                <select name="role_id" required>
                <option value="">----------------------------------------------</option>
               <?php
                include 'db.php'; // Database connection
                $roles = mysqli_query($conn, "SELECT * FROM roles WHERE role_name = 'admin'");
                while ($row = mysqli_fetch_assoc($roles)) {
                 echo "<option value='" . $row['id'] . "'>" . $row['role_name'] . "</option>";
               }
                ?>
                </select>

                <input type="submit" name="register" value="Register">

            </form>
            </div>

<!--===============  =======  ===============--> <!--===============  Sign IN  ===============--> <!--===============  =======  ===============--> 

            <div class="form-container1 sign-in">

                <form action="auth.php" method="post">
                    <h1>Sign In</h1><br>

                    <span>ID Number</span>
                    <input type="number" name="student_id" required placeholder="ID Number">
                    <span>Username</span>
                    <input type="text" name="username" placeholder="Username" required>
                    <span>Password</span>
                    <input type="password" name="password" placeholder="Password" required>

                    <span>Select Role</span>
                    <select name="role_id" required>
                    <option value="">----------------------------------------------</option>
                    <?php
                    include 'db.php';
                    $roles = mysqli_query($conn, "SELECT * FROM roles WHERE role_name IN ('Student', 'Admin')");
                    while ($row = mysqli_fetch_assoc($roles)) {
                    echo "<option value='{$row['id']}'>{$row['role_name']}</option>";
                    }
                    ?>
                    </select>

                    <input type="submit" name="login" value="Login"> 
                    
        <?php
    if (isset($_SESSION['message'])) {
        $type = $_SESSION['message_type'] ?? 'info';
        $color = $type === 'success' ? 'green' : ($type === 'error' ? 'red' : 'black');
        echo "<p style='color: $color; font-weight: bold;'>" . $_SESSION['message'] . "</p>";
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
    }
    ?>
                </form>
            </div>

<!--===============  =======  ===============--> <!--===============  =======  ===============--> <!--===============  =======  ===============--> 


            <div class="toggle-container">
                <div class="toggle">
                    <div class="toggle-panel toggle-left">
                     <div class="logo2">
                        <img src="img/Logo2.png">
                        </div>
                        <div class="fontdesk">
                        <h1>HAVE ACCOUNT?</h1>
                        </div>
                        <p>Enter your personal details to use all of site features</p>
                        <button class="hidden" id="login">Sign In</button>
                    </div>
                    <div class="toggle-panel toggle-right">
                     <div class="logo2"> 
                        <img src="img/Logo2.png">
                        </div>
                        <div class="fontdesk">
                        <h1>NEW HERE?</h1>
                        </div>
                        <p>Sign up and discover a great amount of new opportunities!!</p>
                        <button class="hidden" id="register">Sign Up</button>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
<!--===============  =======  ===============--> <!--===============  =======  ===============--> <!--===============  =======  ===============--> 

 <script>
         showMenu('nav-toggle','nav-menu')

const container = document.getElementById('container1');
const registerBtn = document.getElementById('register');
const loginBtn = document.getElementById('login');

registerBtn.addEventListener('click', () => {
   container.classList.add("active");
});

loginBtn.addEventListener('click', () => {
   container.classList.remove("active");
});
      </script>

   </body>
</html>