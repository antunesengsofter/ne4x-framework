package main

import (
	"log"
	"os"
	"os/signal"
	"syscall"

	"github.com/antunesengsofter/go-grpc-template/internal/config"
	"github.com/antunesengsofter/go-grpc-template/internal/server"
)

func main() {
	log.Println("Iniciando o servidor gRPC Go da raiz...")
	
	cfg := config.Load()
	
	s := server.New(cfg)
	
	go func() {
		if err := s.Start(); err != nil {
			log.Fatalf("Falha ao iniciar o servidor: %v", err)
		}
	}()
	
	// Graceful shutdown
	stop := make(chan os.Signal, 1)
	signal.Notify(stop, syscall.SIGINT, syscall.SIGTERM)
	<-stop
	
	log.Println("Parando o servidor gRPC...")
	s.Stop()
	log.Println("Servidor finalizado com sucesso.")
}
