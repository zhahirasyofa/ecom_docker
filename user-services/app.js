const express = require("express");
const { Sequelize, DataTypes } = require("sequelize");
const cors = require("cors");
const app = express();

// PENTING: Gunakan port 3001 agar sesuai dengan mapping Docker yang kita sepakati
const port = 3001;

app.use(cors());
app.use(express.json());
app.use(express.urlencoded({ extended: true }));

// 1. Konfigurasi Koneksi (Ambil dari Environment Variable Docker)
const sequelize = new Sequelize(
  process.env.DB_NAME || "user_db",
  process.env.DB_USER || "user_admin",
  process.env.DB_PASS || "user_password",
  {
    host: process.env.DB_HOST || "localhost",
    dialect: "postgres", // Tetap Postgres
    port: process.env.DB_PORT || 5432,
    logging: false,
  }
);

// 2. Model User
const User = sequelize.define("User", {
  name: {
    type: DataTypes.STRING,
    allowNull: false,
  },
  email: {
    type: DataTypes.STRING,
    allowNull: false,
    unique: true,
  },
  password: {
    type: DataTypes.STRING,
    allowNull: false,
  },
});

// 3. Fungsi Koneksi dengan Retry (Agar tidak crash saat container baru nyala)
const connectWithRetry = async () => {
  let retries = 5;
  while (retries) {
    try {
      await sequelize.authenticate();
      console.log("✅ Connected to PostgreSQL");

      // Sinkronisasi tabel
      await sequelize.sync();
      console.log("✅ Tables synchronized");

      // Jalankan server
      app.listen(port, () => {
        console.log(`🚀 User Service running on port ${port}`);
      });
      return; // Keluar loop jika sukses
    } catch (err) {
      console.log(`⏳ DB not ready, retrying in 5s... (${retries} left)`);
      retries -= 1;
      await new Promise((res) => setTimeout(res, 5000)); // Tunggu 5 detik
    }
  }
  console.error("❌ Could not connect to database after multiple retries");
  process.exit(1);
};

// Mulai koneksi
connectWithRetry();

// --- ROUTES ---
app.get("/users", async (req, res) => {
  try {
    const users = await User.findAll();
    res.json({ status: "success", data: users });
  } catch (err) {
    res.status(500).json({ error: err.message });
  }
});

app.post("/users", async (req, res) => {
  try {
    const newUser = await User.create(req.body);
    res.json({ status: "success", message: "User created", data: newUser });
  } catch (err) {
    res.status(400).json({ error: err.message });
  }
});