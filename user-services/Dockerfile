# Gunakan image Node.js yang ringan
FROM node:18-alpine

# Set direktori kerja di dalam container
WORKDIR /app

# Copy package.json terlebih dahulu untuk install dependencies
COPY package.json ./

# Install dependencies
RUN npm install

# Copy semua file source code
COPY . .

# Expose port 4000 sesuai request
EXPOSE 4000

# Jalankan aplikasi
CMD ["npm", "start"]