<?php
session_start();
require_once "db_connect.php";

$error = "";
$success = "";

// Handle LOGIN
if (isset($_POST["login"])) {
  $email = trim($_POST["email"]);
  $password = $_POST["password"];

  $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();  
  $result = $stmt->get_result();

  if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    if (password_verify($password, $user["password"])) {
      $_SESSION["user_id"] = $user["id"];
      $_SESSION["name"] = $user["name"];
      $_SESSION["role"] = $user["role"];

      if ($user["role"] == "admin") {
        header("Location: admin_dashboard.php");
      } else {
        header("Location: user_dashboard.php");
      }
      exit;
    } else {
      $error = "Invalid password.";
    }
  } else {
    $error = "No account found with that email.";
  }
}

// Handle SIGNUP
if (isset($_POST["signup"])) {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $birthdate = $_POST["birthdate"]; // changed from age
    $role = $_POST["role"];

    if (!$birthdate) {
        $error = "Please enter your birthdate.";
    } else {
        // Calculate age
        $today = new DateTime();
        $dob = new DateTime($birthdate);
        $age = $today->diff($dob)->y;

        if ($age < 18) {
            $error = "You must be at least 18 years old.";
        } else {
            // Check if email already exists
            $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check->bind_param("s", $email);
            $check->execute();
            $result = $check->get_result();
            $check->close();

            if ($result->num_rows > 0) {
                $error = "Email already registered.";
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                // Store birthdate instead of age
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, birthdate, role) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $name, $email, $hashed, $birthdate, $role);
                if ($stmt->execute()) {
                    $success = "Account created successfully. Please log in.";
                } else {
                    $error = "Error creating account.";
                }
                $stmt->close();
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Hawak Kamay Services</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    /* --- [Your exact CSS preserved 100%] --- */
    *{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}
    body{background:linear-gradient(135deg,#000,#42125a);color:white;overflow-x:hidden;scroll-behavior:smooth;}
    header{display:flex;justify-content:space-between;align-items:center;padding:20px 60px;position:fixed;top:0;left:0;width:100%;background:rgba(0,0,0,0.6);backdrop-filter:blur(10px);z-index:1000;}
    .logo{display:flex;align-items:center;gap:10px;font-weight:600;font-size:1.2rem;color:#fff;}
    .logo img{width:40px;height:40px;filter:brightness(1.3);}
    nav a{text-decoration:none;color:white;margin:0 15px;font-weight:500;transition:color .3s;}
    nav a:hover{color:#b565e3;}
    .auth-buttons{display:flex;gap:15px;}
    .auth-buttons a{padding:8px 16px;border-radius:25px;border:1px solid #b565e3;color:white;text-decoration:none;transition:all .3s;}
    .auth-buttons a:hover{background:#b565e3;}
    .hero{height:100vh;display:flex;align-items:flex-start;justify-content:flex-start;background:linear-gradient(135deg,#000,#42125a);position:relative;}
    .hero-text{position:absolute;top:58%;left:7%;transform:translateY(-50%);text-align:left;}
    .hero-text h1{font-size:5rem;font-weight:700;background:linear-gradient(90deg,#b565e3,#fff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:10px;}
    .hero-text p{font-size:1.3rem;color:#dcdcdc;}
    .hero-button{position:absolute;bottom:40px;right:60px;padding:14px 28px;background:#b565e3;color:white;border:none;border-radius:30px;font-weight:600;cursor:pointer;box-shadow:0 4px 12px rgba(181,101,227,.3);transition:all .3s ease;}
    .hero-button:hover{background:#9c4dd2;transform:translateY(-3px);box-shadow:0 6px 14px rgba(181,101,227,.4);}
    section{min-height:100vh;padding:120px 60px 60px;text-align:center;display:flex;flex-direction:column;justify-content:center;align-items:center;}
    section h1{font-size:2.5rem;margin-bottom:15px;background:linear-gradient(90deg,#b565e3,#fff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
    section p{max-width:700px;line-height:1.6;color:#dcdcdc;}
    .services{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:30px;margin-top:40px;width:100%;max-width:1000px;}
    .service-card{background:rgba(255,255,255,.05);padding:30px;border-radius:15px;transition:all .3s;border:1px solid transparent;}
    .service-card:hover{transform:translateY(-10px);border-color:#b565e3;background:rgba(255,255,255,.08);}
    .contact-info{margin-top:20px;font-size:1.1rem;color:#dcdcdc;}
    .contact-info a{color:#b565e3;text-decoration:none;margin:0 8px;}
    .contact-info a:hover{text-decoration:underline;}
    footer{text-align:center;padding:20px;background:rgba(0,0,0,.4);font-size:.9rem;color:#aaa;}
    .modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.8);justify-content:center;align-items:center;z-index:2000;}
    .modal.active{display:flex;}
    .modal-content{background:#1e1e1e;padding:40px;border-radius:15px;width:90%;max-width:400px;text-align:center;position:relative;}
    .close{position:absolute;top:20px;right:30px;font-size:1.5rem;cursor:pointer;color:white;}
    input,select{padding:12px;border-radius:8px;border:none;outline:none;margin-bottom:10px;width:100%;}
    button{padding:12px;background:#b565e3;color:white;border:none;border-radius:8px;cursor:pointer;font-weight:600;transition:background .3s;}
    button:hover{background:#9c4dd2;}
    .error,.success{text-align:center;margin-top:10px;font-size:.9em;}
    .error{color:#ff8080;}
    .success{color:#90ee90;}
    @media(max-width:768px){header{padding:20px 30px;}.hero-text{top:60%;left:6%;}.hero-text h1{font-size:3rem;}.hero-button{right:30px;bottom:30px;padding:12px 22px;}section{padding:100px 30px;}}  

    .hero-overlay {
  position: absolute;
  right: 12%;   /* adjust inward from right edge */
  top: 55%;     /* centers vertically around the middle */
  transform: translateY(-50%);
  width: 450px; /* scale image size as needed */
  opacity: 0.9;
  pointer-events: none;
  z-index: 1;
}

@media (max-width: 1024px) {
  .hero-overlay {
    right: 5%;
    top: 60%;
    width: 280px;
  }
}

@media (max-width: 768px) {
  .hero-overlay {
    display: none; /* hides on small screens if it overlaps text */
  }
}

.service-card {
  background: rgba(255, 255, 255, 0.06);
  padding: 30px;
  border-radius: 18px;
  border: 1px solid transparent;
  box-shadow: 0 0 20px rgba(181, 101, 227, 0.1);
  transition: all 0.3s ease;
  text-align: left;
  position: relative;
}

.service-card:hover {
  transform: translateY(-10px);
  border-color: #b565e3;
  background: rgba(255, 255, 255, 0.1);
}

.service-card h3 {
  font-size: 1.4rem;
  margin-bottom: 10px;
  color: #fff;
}

.service-card p {
  color: #dcdcdc;
  margin-bottom: 20px;
  line-height: 1.5;
}

.interest-rate {
  font-weight: 600;
  color: #b565e3;
  margin-bottom: 15px;
  font-size: 1rem;
}

.interest-rate span {
  color: #fff;
  font-weight: 500;
}

.apply-btn {
  background: linear-gradient(90deg, #b565e3, #9c4dd2);
  border: none;
  color: white;
  font-weight: 600;
  border-radius: 30px;
  padding: 10px 20px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.apply-btn:hover {
  transform: scale(1.05);
  box-shadow: 0 0 15px rgba(181, 101, 227, 0.4);
}  .apply-btn
.about-section {
  background: linear-gradient(180deg, #1a0026, #14001a);
  color: #fff;
  text-align: center;
  padding: 100px 40px;
}

.about-section h2 {
  font-size: 3rem;
  font-weight: 800;
  color: #e6b8ff;
  margin-bottom: 10px;
}

.about-subtitle {
  font-size: 1.4rem;
  color: #f0d0ff;
  font-weight: 500;
  margin-bottom: 15px;
}

.about-description {
  font-size: 1.1rem;
  color: #d4d4d4;
  max-width: 800px;
  margin: 0 auto 70px auto;
  line-height: 1.7;
}

.about-icons {
  display: flex;
  justify-content: center;
  align-items: flex-start;
  gap: 100px;
  flex-wrap: wrap;
}

.about-item {
  text-align: center;
  max-width: 260px;
}

.about-item img {
  width: 130px;
  height: 130px;
  object-fit: contain;
  margin-bottom: 20px;
  transition: transform 0.3s ease;
}

.about-item img:hover {
  transform: scale(1.1);
}

.about-item h3 {
  font-size: 1.3rem;
  color: #e6b8ff;
  margin-bottom: 8px;
}

.about-item p {
  font-size: 1rem;
  color: #c8c8c8;
  line-height: 1.5;
}

/* Responsive */
@media (max-width: 768px) {
  .about-icons {
    flex-direction: column;
    gap: 50px;
  }

  .about-section h2 {
    font-size: 2.4rem;
  }

  .about-item img {
    width: 100px;
    height: 100px;
  }
}  

.stories-section {
  background: linear-gradient(180deg, #14001a, #1a0026);
  color: white;
  text-align: center;
  padding: 120px 40px;
}

.stories-section h2 {
  font-size: 3rem;
  font-weight: 800;
  color: #e6b8ff;
  margin-bottom: 15px;
}

.stories-subtitle {
  font-size: 1.2rem;
  color: #f0d0ff;
  font-weight: 400;
  margin-bottom: 70px;
}

.stories-container {
  display: flex;
  justify-content: center;
  align-items: stretch;
  gap: 50px;
  flex-wrap: wrap;
}

.story-card {
  background: rgba(255, 255, 255, 0.06);
  border-radius: 25px;
  padding: 30px 25px;
  width: 320px;
  transition: all 0.3s ease;
  text-align: center;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
}

.story-card:hover {
  background: rgba(255, 255, 255, 0.1);
  transform: translateY(-8px);
}

.story-avatar {
  width: 90px;
  height: 90px;
  border-radius: 50%;
  object-fit: cover;
  margin-bottom: 20px;
  border: 2px solid #e6b8ff;
}

.story-card h3 {
  font-size: 1.3rem;
  font-weight: 600;
  color: #fff;
  margin-bottom: 5px;
}

.verified {
  color: #4ec3ff;
  font-size: 1.1rem;
}

.user-role {
  font-size: 0.95rem;
  color: #d0aaff;
  margin-bottom: 15px;
}

.story-text {
  font-size: 1rem;
  color: #d6d6d6;
  line-height: 1.6;
  font-style: italic;
}

/* Responsive */
@media (max-width: 768px) {
  .stories-container {
    flex-direction: column;
    align-items: center;
    gap: 40px;
  }

  .story-card {
    width: 90%;
  }

  .stories-section h2 {
    font-size: 2.5rem;
  }
}


  </style>
</head>
<body>
  <header>
    <div class="logo">
      <img src="https://cdn-icons-png.flaticon.com/512/1042/1042320.png" alt="logo">
      <span>Hawak Kamay</span>
    </div>

    <nav>
      <a href="#about">About</a>
      <a href="#services">Services</a>
      <a href="#contact">Contact</a>
    </nav>

    <div class="auth-buttons">
      <a href="#" id="loginBtn">Login</a>
      <a href="#" id="signupBtn">Sign Up</a>
    </div>
  </header>

  <!-- HERO -->
  <section class="hero" id="home">
  <div class="hero-text">
    <h1>Hawak-Kamay</h1>
    <p>Building trust, bridging dreams.</p>
  </div>

  <!-- Overlay Image -->
  <img src="pesophbb.png" alt="overlay" class="hero-overlay">

  <button class="hero-button" onclick="document.querySelector('#about').scrollIntoView({behavior:'smooth'})">
    Learn More
  </button>
</section>


  <!-- ABOUT -->
  <section class="about-section" id="about">
  <h2>About Us</h2>
  <p class="about-subtitle">Fast, reliable, and easy financial services you can trust.</p>
  <p class="about-description">
    At Hawak-Kamay Services, we believe in partnership, trust, and progress.
    Our mission is to provide reliable and transparent financial services
    that empower individuals and businesses to grow together.
  </p>

  <div class="about-icons">
    <div class="about-item">
      <img src="fasttimeicon.png" alt="Fast Service">
      <h3>Fast Processing</h3>
      <p>Quick approvals to get your funds right when you need them.</p>
    </div>
    <div class="about-item">
      <img src="reliableicon.png" alt="Reliable Service">
      <h3>Reliable Support</h3>
      <p>Trusted service with transparency and consistency.</p>
    </div>
    <div class="about-item">
      <img src="easyicon.png" alt="Easy Service">
      <h3>Easy Application</h3>
      <p>Simplified process for a stress-free loan experience.</p>
    </div>
  </div>
</section>


  <!-- SERVICES -->
 <!-- SERVICES -->
<section id="services">
  <h1>Our Services</h1>
  <div class="services">
    <div class="service-card">
      <h3>💰 Personal Loans</h3>
      <p>Flexible loans tailored for your personal needs, with fair interest and easy repayment options.</p>
      <div class="interest-rate">Interest Rate: <span>5% - 7%</span></div>
      <button class="apply-btn">Apply Now</button>
    </div>

    <div class="service-card">
      <h3>🏢 Business Assistance</h3>
      <p>Helping startups and entrepreneurs fund their ideas with accessible and transparent programs.</p>
      <div class="interest-rate">Interest Rate: <span>6% - 8%</span></div>
      <button class="apply-btn">Apply Now</button>
    </div>

    
    <div class="service-card">
      <h3>🏠 Home Loans</h3>
      <p>Turn your dream house into reality with our affordable, long-term home financing solutions.</p>
      <div class="interest-rate">Interest Rate: <span>4.5% - 6.5%</span></div>
      <button class="apply-btn">Apply Now</button>
    </div>

    <div class="service-card">
      <h3>🚗 Auto Loans</h3>
      <p>Own your dream car through fast approval and flexible monthly repayment plans.</p>
      <div class="interest-rate">Interest Rate: <span>5% - 7.5%</span></div>
      <button class="apply-btn">Apply Now</button>
    </div>

    <div class="service-card">
      <h3>🎓 Educational Loans</h3>
      <p>Invest in your future with our educational loans that cover tuition, books, and other school expenses — designed for students and lifelong learners.</p>
      <div class="interest-rate">Interest Rate: <span>3.5% - 5.5%</span></div>
      <button class="apply-btn">Apply Now</button>
    </div>
  </div>
</section>

<!--b-->  

<section class="stories-section" id="stories">
  <h2>Stories of People</h2>
  <p class="stories-subtitle">Real experiences from individuals who trusted Hawak-Kamay Services.</p>

  <div class="stories-container">
    <div class="story-card">
      <img src="op1.jpg" alt="User 1" class="story-avatar">
      <h3>Kyle Santos <span class="verified">✔</span></h3>
      <p class="user-role">Small Business Owner</p>
      <p class="story-text">
        “Hawak-Kamay helped me expand my sari-sari store faster than I imagined. Their support and
        transparency made the process so easy!”
      </p>
    </div>

    <div class="story-card">
      <img src="op2.jpg" alt="User 2" class="story-avatar">
      <h3>James Cruz <span class="verified">✔</span></h3>
      <p class="user-role">Freelancer</p>
      <p class="story-text">
        “The approval was quick and straightforward. I got the funds I needed to upgrade my home office setup. Highly recommended!”
      </p>
    </div>

    <div class="story-card">
      <img src="op3.jpg" alt="User 3" class="story-avatar">
      <h3>Chester Lopez <span class="verified">✔</span></h3>
      <p class="user-role">Student</p>
      <p class="story-text">
        “Their educational loan helped me continue my studies without worrying about tuition. Thank you, Hawak-Kamay!”
      </p>
    </div>
  </div>
</section>




  <!-- CONTACT -->
  <section id="contact">
    <h1>Contact Us</h1>
    <div class="contact-info">
      <p>📞 Phone: <a href="tel:+639123456789">+63 912 345 6789</a></p>
      <p>📧 Email: <a href="https://swaghero1.github.io/portfolio/#projects">info@hawakkamay.com</a></p>
      <p>🌐 Follow us: <a href="https://www.facebook.com/messages/t/30743419195304554">Facebook</a> | <a href="https://www.instagram.com/">Instagram</a> | <a href="#">LinkedIn</a></p>
    </div>
  </section>

  <footer>© 2025 Hawak-Kamay Services. All rights reserved.</footer>

  <!-- LOGIN MODAL -->
  <div class="modal" id="loginModal">
    <span class="close" id="closeLogin">&times;</span>
    <div class="modal-content">
      <h2>Login</h2>
      <form method="POST">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login">Login</button>
      </form>
      <?php if ($error) echo "<p class='error'>$error</p>"; ?>
      <?php if ($success) echo "<p class='success'>$success</p>"; ?>
    </div>
  </div>

  <!-- SIGNUP MODAL -->
  <div class="modal" id="signupModal">
    <span class="close" id="closeSignup">&times;</span>
    <div class="modal-content">
      <h2>Sign Up</h2>
      <form method="POST">
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <input type="date" name="birthdate" placeholder="Birthdate" required
               max="<?= date('Y-m-d', strtotime('-18 years')) ?>">
        <select name="role" required>
          <option value="">Select Role</option>
          <option value="loaner">Loaner</option>
          <option value="admin">Admin</option>
        </select>
        <button type="submit" name="signup">Create Account</button>
      </form>
      <?php if ($error) echo "<p class='error'>$error</p>"; ?>
      <?php if ($success) echo "<p class='success'>$success</p>"; ?>
    </div>
</div>



  <script>  
  const loginBtn = document.getElementById('loginBtn');
  const signupBtn = document.getElementById('signupBtn');
  const loginModal = document.getElementById('loginModal');
  const signupModal = document.getElementById('signupModal');
  const closeLogin = document.getElementById('closeLogin');
  const closeSignup = document.getElementById('closeSignup');

  // Open/close login/signup modals
  loginBtn.onclick = () => loginModal.classList.add('active');
  signupBtn.onclick = () => signupModal.classList.add('active');
  closeLogin.onclick = () => loginModal.classList.remove('active');
  closeSignup.onclick = () => signupModal.classList.remove('active');

  window.onclick = (e) => {
    if (e.target === loginModal) loginModal.classList.remove('active');
    if (e.target === signupModal) signupModal.classList.remove('active');
  };

  // APPLY / CONSULT BUTTONS → trigger login modal if not logged in
  <?php if (!isset($_SESSION['user_id'])): ?>
  document.querySelectorAll('.apply-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      loginModal.classList.add('active');
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  });
  <?php else: ?>
  // if logged in, redirect normally
  document.querySelectorAll('.apply-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      window.location.href = "user_dashboard.php"; // or desired page
    });
  });
  <?php endif; ?>
</script>


</body>
</html>
