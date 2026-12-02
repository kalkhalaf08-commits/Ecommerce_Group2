# Stage 1: Build the application using Eclipse Temurin JDK 25
FROM eclipse-temurin:25-jdk AS build
WORKDIR /app
COPY . .
# الشرح بالعربي: ملفات Windows تنتهي بـ CRLF، ويرفضها Linux داخل الحاوية.
# نحوّلها إلى LF قبل التشغيل، ونجعل mvnw قابلاً للتنفيذ.
RUN sed -i 's/\r$//' mvnw && chmod +x mvnw
RUN ./mvnw clean package -DskipTests

# Stage 2: Run the application using the matching lightweight JRE 25 image
FROM eclipse-temurin:25-jre
WORKDIR /app
COPY --from=build /app/target/*.jar app.jar
EXPOSE 8080
ENTRYPOINT ["java", "-jar", "app.jar"]
