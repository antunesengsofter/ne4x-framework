package config

import "os"

type Config struct {
	GRPCPort    string
	LogLevel    string
	DatabaseURL string
}

func Load() *Config {
	port := os.Getenv("GRPC_PORT")
	if port == "" {
		port = "50051"
	}
	
	logLevel := os.Getenv("LOG_LEVEL")
	if logLevel == "" {
		logLevel = "info"
	}
	
	dbURL := os.Getenv("DATABASE_URL")
	if dbURL == "" {
		dbURL = "postgresql://user:password@localhost:5432/projetos_ia"
	}
	
	return &Config{
		GRPCPort:    port,
		LogLevel:    logLevel,
		DatabaseURL: dbURL,
	}
}
