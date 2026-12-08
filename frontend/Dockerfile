FROM node:22-alpine

WORKDIR /app

# Install dependencies first so Docker caches them while only the code changes.
COPY package.json package-lock.json ./
RUN npm ci

COPY . .

EXPOSE 5173
CMD ["npm", "run", "dev"]
