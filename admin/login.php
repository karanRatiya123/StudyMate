<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #1A1614;
            color: #F5F1EE;
        }

        /* Background decoration */
        body::before {
            content: "";
            position: fixed;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: rgba(196, 92, 62, 0.08);
            top: -180px;
            left: -180px;
        }

        body::after {
            content: "";
            position: fixed;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: rgba(196, 92, 62, 0.06);
            bottom: -150px;
            right: -120px;
        }

        /* Login Card */
        .login-container {
            position: relative;
            z-index: 2;
            width: 420px;
            background: #241F1C;
            padding: 42px;
            border-radius: 18px;
            border: 1px solid rgba(255, 255, 255, 0.06);
            box-shadow: 0 25px 70px rgba(0, 0, 0, 0.45);
        }

        /* Logo */
        .logo {
            width: 58px;
            height: 58px;
            margin: 0 auto 22px;
            border-radius: 14px;
            background: #C45C3E;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            font-weight: bold;
            color: white;
            box-shadow: 0 8px 25px rgba(196, 92, 62, 0.25);
        }

        h1 {
            text-align: center;
            font-size: 27px;
            margin-bottom: 9px;
        }

        .subtitle {
            text-align: center;
            color: #A9A09B;
            font-size: 14px;
            margin-bottom: 32px;
        }

        /* Input Group */
        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #E8E1DD;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper span {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #8F8782;
            font-size: 16px;
        }

        input {
            width: 100%;
            height: 50px;
            padding: 0 15px 0 43px;
            background: #2E2824;
            border: 1px solid #3A332F;
            border-radius: 10px;
            outline: none;
            color: #F5F1EE;
            font-size: 14px;
            transition: 0.25s;
        }

        input::placeholder {
            color: #77706C;
        }

        input:focus {
            border-color: #C45C3E;
            box-shadow: 0 0 0 3px rgba(196, 92, 62, 0.12);
        }

        /* Password eye */
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #8F8782;
            font-size: 14px;
        }

        /* Options */
        .options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 5px 0 25px;
            font-size: 13px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #A9A09B;
        }

        .remember input {
            width: 15px;
            height: 15px;
            padding: 0;
            accent-color: #C45C3E;
            box-shadow: none;
        }

.user-login {
    color: #C45C3E;
    text-decoration: none;
    transition: 0.2s;
}

.user-login:hover {
    color: #DD7658;
}

        /* Login Button */
        .login-btn {
            width: 100%;
            height: 51px;
            border: none;
            border-radius: 10px;
            background: #C45C3E;
            color: white;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.25s;
        }

        .login-btn:hover {
            background: #D66A4A;
            transform: translateY(-1px);
            box-shadow: 0 10px 25px rgba(196, 92, 62, 0.25);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        /* Error */
        .error-message {
            display: none;
            background: rgba(196, 92, 62, 0.12);
            border: 1px solid rgba(196, 92, 62, 0.25);
            color: #E9876B;
            padding: 11px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 13px;
            text-align: center;
        }

        /* Footer */
        .security {
            text-align: center;
            color: #706965;
            font-size: 12px;
            margin-top: 25px;
        }

        /* Responsive */
        @media (max-width: 500px) {
            .login-container {
                width: calc(100% - 30px);
                padding: 32px 25px;
            }
        }
    </style>
</head>

<body>

    <div class="login-container">

        <div class="logo">A</div>

        <h1>Welcome Back, Admin</h1>

        <p class="subtitle">
            Sign in to access your administration panel
        </p>

        <form id="loginForm">

            <div class="input-group">
                <label for="email">Email / Username</label>

                <div class="input-wrapper">
                    <span>✉</span>
                    <input
                        type="text"
                        id="email"
                        placeholder="Enter your email or username"
                        required
                    >
                </div>
            </div>

            <div class="input-group">
                <label for="password">Password</label>

                <div class="input-wrapper">
                    <span>🔒</span>

                    <input
                        type="password"
                        id="password"
                        placeholder="Enter your password"
                        required
                    >

                    <span
                        class="password-toggle"
                        id="togglePassword"
                    >👁</span>
                </div>
            </div>

            <div class="error-message" id="errorMessage">
                Invalid username or password.
            </div>

            <div class="options">

    <label class="remember">
        <input type="checkbox" id="remember">
        Remember me
    </label>

    <a href="../login.php" class="user-login">
        User Login
    </a>

</div>
            <button type="submit" class="login-btn">
                LOGIN
            </button>

        </form>

        <div class="security">
            🔐 Secure Admin Access
        </div>

    </div>


    <script>

        // Show / Hide Password
        const password = document.getElementById("password");
        const togglePassword = document.getElementById("togglePassword");

        togglePassword.addEventListener("click", function () {

            if (password.type === "password") {
                password.type = "text";
                togglePassword.textContent = "🙈";
            } else {
                password.type = "password";
                togglePassword.textContent = "👁";
            }

        });


        // Login
        const loginForm = document.getElementById("loginForm");
        const errorMessage = document.getElementById("errorMessage");

        loginForm.addEventListener("submit", function (event) {

            event.preventDefault();

            const username = document.getElementById("email").value;
            const userPassword = document.getElementById("password").value;

            /*
                Demo login credentials

                Username: admin
                Password: admin123
            */

            if (username === "admin" && userPassword === "admin123") {

                errorMessage.style.display = "none";

                alert("Login successful!");

                // Change this to your dashboard page
                window.location.href = "dashboard.html";

            } else {

                errorMessage.style.display = "block";

            }

        });

    </script>

</body>
</html>