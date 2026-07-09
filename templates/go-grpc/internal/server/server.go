package server

import (
	"fmt"
	"net"
	"log"

	"google.golang.org/grpc"
	"github.com/antunesengsofter/go-grpc-template/internal/config"
)

type Server struct {
	config     *config.Config
	grpcServer *grpc.Server
}

func New(cfg *config.Config) *Server {
	return &Server{
		config:     cfg,
		grpcServer: grpc.NewServer(),
	}
}

func (s *Server) Start() error {
	lis, err := net.Listen("tcp", fmt.Sprintf(":%s", s.config.GRPCPort))
	if err != nil {
		return fmt.Errorf("falha ao escutar porta %s: %w", s.config.GRPCPort, err)
	}
	
	log.Printf("Servidor gRPC rodando e escutando na porta %s", s.config.GRPCPort)
	return s.grpcServer.Serve(lis)
}

func (s *Server) Stop() {
	s.grpcServer.GracefulStop()
}
