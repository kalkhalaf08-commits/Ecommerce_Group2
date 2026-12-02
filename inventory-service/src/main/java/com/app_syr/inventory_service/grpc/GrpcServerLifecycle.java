//package com.app_syr.inventory_service.grpc;
//
//import io.grpc.BindableService;
//import io.grpc.Server;
//import io.grpc.ServerBuilder;
//import io.grpc.protobuf.services.HealthStatusManager;
//import io.grpc.protobuf.services.ProtoReflectionService;
//import org.slf4j.Logger;
//import org.slf4j.LoggerFactory;
//import org.springframework.beans.factory.annotation.Value;
//import org.springframework.context.SmartLifecycle;
//import org.springframework.stereotype.Component;
//
//import java.io.IOException;
//import java.util.List;
//import java.util.concurrent.TimeUnit;
//
///**
// * Runs the gRPC server next to the embedded Tomcat, tied to the Spring application lifecycle:
// * it starts after the context (and database) is ready and shuts down gracefully with the application.
// */
//@Component
//public class GrpcServerLifecycle implements SmartLifecycle {
//
//    private static final Logger log = LoggerFactory.getLogger(GrpcServerLifecycle.class);
//
//    private final List<BindableService> services;
//    private final int port;
//    private final boolean reflectionEnabled;
//
//    private volatile Server server;
//
//    public GrpcServerLifecycle(List<BindableService> services,
//                               @Value("${grpc.server.port:9090}") int port,
//                               @Value("${grpc.server.reflection-enabled:true}") boolean reflectionEnabled) {
//        this.services = services;
//        this.port = port;
//        this.reflectionEnabled = reflectionEnabled;
//    }
//
//    @Override
//    public void start() {
//        ServerBuilder<?> builder = ServerBuilder.forPort(port);
//        for (BindableService service : services) {
//            builder.addService(service);
//        }
//
//        HealthStatusManager health = new HealthStatusManager();
//        builder.addService(health.getHealthService());
//
//        if (reflectionEnabled) {
//            builder.addService(ProtoReflectionService.newInstance());
//        }
//
//        try {
//            server = builder.build().start();
//        } catch (IOException e) {
//            throw new IllegalStateException("Cannot start the gRPC server on port " + port, e);
//        }
//        log.info("gRPC server listening on port {}", server.getPort());
//    }
//
//    @Override
//    public void stop() {
//        Server current = server;
//        if (current == null) {
//            return;
//        }
//        current.shutdown();
//        try {
//            if (!current.awaitTermination(10, TimeUnit.SECONDS)) {
//                current.shutdownNow();
//            }
//        } catch (InterruptedException e) {
//            Thread.currentThread().interrupt();
//            current.shutdownNow();
//        }
//        log.info("gRPC server stopped");
//    }
//
//    @Override
//    public boolean isRunning() {
//        Server current = server;
//        return current != null && !current.isShutdown();
//    }
//
//    /** Actual bound port (useful when configured with port 0 in tests). */
//    public int getPort() {
//        Server current = server;
//        return current != null ? current.getPort() : port;
//    }
//}
