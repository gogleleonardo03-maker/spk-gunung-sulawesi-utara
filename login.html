
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Gunung Sulut</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&family=Quicksand:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            font-family: 'Nunito', sans-serif;
            background: linear-gradient(135deg, #e7f3ed, #d8eaf0);
        }

        .login-box {
            width: 100%;
            max-width: 420px;
            padding: 38px;
            background: #ffffff;
            border-radius: 22px;
            box-shadow: 0 12px 40px rgba(40, 89, 77, 0.13);
        }

        .logo {
            text-align: center;
            color: #28594d;
            font-family: 'Quicksand', sans-serif;
            font-size: 25px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .logo span {
            color: #78a995;
        }

        .subtitle {
            text-align: center;
            color: #71847c;
            margin-bottom: 30px;
        }

        h2 {
            color: #28594d;
            text-align: center;
            margin-bottom: 24px;
        }

        label {
            display: block;
            color: #35594e;
            font-weight: 700;
            margin-bottom: 7px;
        }

        input {
            width: 100%;
            padding: 13px;
            margin-bottom: 18px;
            border: 1px solid #cbded4;
            border-radius: 10px;
            outline: none;
            font-family: inherit;
            font-size: 15px;
        }

        input:focus {
            border-color: #78a995;
            box-shadow: 0 0 0 3px rgba(120, 169, 149, 0.15);
        }

        button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: #28594d;
            color: white;
            font-size: 16px;
            font-weight: 800;
            cursor: pointer;
            font-family: inherit;
        }

        button:hover {
            background: #397563;
        }

        button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        #pesan {
            margin-top: 17px;
            text-align: center;
            font-size: 14px;
            color: #b23b3b;
        }

        .back {
            display: block;
            text-align: center;
            margin-top: 22px;
            color: #527c6b;
            text-decoration: none;
            font-weight: 700;
        }
    </style>
</head>

<body>

    <div class="login-box">
        <div class="logo">GUNUNG<span>SULUT</span></div>
        <p class="subtitle">Sistem Pendukung Keputusan AHP–TOPSIS</p>

        <h2>Login Administrator</h2>

        <form id="formLogin">
            <label for="email">Email Admin</label>
            <input
                type="email"
                id="email"
                placeholder="Masukkan email admin"
                required
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                placeholder="Masukkan password"
                required
            >

            <button type="submit" id="tombolLogin">
                Masuk
            </button>
        </form>

        <p id="pesan"></p>

        <a href="index.html" class="back">← Kembali ke Beranda</a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
    <script src="supabase-config.js"></script>

    <script>
        const formLogin = document.getElementById("formLogin");
        const pesan = document.getElementById("pesan");
        const tombolLogin = document.getElementById("tombolLogin");

        formLogin.addEventListener("submit", async function(event) {
            event.preventDefault();

            pesan.textContent = "";
            tombolLogin.disabled = true;
            tombolLogin.textContent = "Memeriksa...";

            const email = document.getElementById("email").value.trim();
            const password = document.getElementById("password").value;

            try {
                const { data, error } =
                    await supabaseClient.auth.signInWithPassword({
                        email: email,
                        password: password
                    });

                if (error) {
                    throw error;
                }

                const { data: profil, error: errorProfil } =
                    await supabaseClient
                        .from("admin_profiles")
                        .select("username")
                        .eq("user_id", data.user.id)
                        .maybeSingle();

                if (errorProfil) {
                    throw errorProfil;
                }

                if (!profil) {
                    await supabaseClient.auth.signOut();
                    throw new Error("Akun ini tidak terdaftar sebagai administrator.");
                }

                window.location.href = "admin.html";

            } catch (error) {
                pesan.textContent = error.message ||
                    "Login gagal. Silakan coba kembali.";

                tombolLogin.disabled = false;
                tombolLogin.textContent = "Masuk";
            }
        });
    </script>

</body>
</html>
