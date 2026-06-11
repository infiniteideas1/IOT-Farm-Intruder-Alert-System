#include "esp_camera.h"
#include <WiFi.h>
#include <HTTPClient.h>
#include "config.h"  // Load WiFi credentials, server URL, and API key

// Ultrasonic sensor pins
const int trigPin = 14;  // IO14
const int echoPin = 15;  // IO15

// Distance threshold (60cm)
const float distanceThreshold = 60.0;

// Variables for ultrasonic sensor
long duration;
float distance;

// Camera config (AI Thinker ESP32-CAM)
void startCamera() {
  camera_config_t config;
  config.ledc_channel = LEDC_CHANNEL_0;
  config.ledc_timer   = LEDC_TIMER_0;
  config.pin_d0 = 5;  config.pin_d1 = 18; config.pin_d2 = 19;
  config.pin_d3 = 21; config.pin_d4 = 36; config.pin_d5 = 39;
  config.pin_d6 = 34; config.pin_d7 = 35; config.pin_xclk = 0;
  config.pin_pclk = 22; config.pin_vsync = 25; config.pin_href = 23;
  config.pin_sscb_sda = 26; config.pin_sscb_scl = 27;
  config.pin_pwdn = 32; config.pin_reset = -1;
  config.xclk_freq_hz = 20000000;
  config.pixel_format = PIXFORMAT_JPEG;
  config.frame_size = FRAMESIZE_VGA;
  config.jpeg_quality = 12;
  config.fb_count = 1;

  if (esp_camera_init(&config) != ESP_OK) {
    Serial.println("Camera init failed");
    while (true);
  }
}

// Function to read ultrasonic sensor distance
float readDistance() {
  // Clear the trig pin
  digitalWrite(trigPin, LOW);
  delayMicroseconds(2);
  
  // Set the trig pin HIGH for 10 microseconds
  digitalWrite(trigPin, HIGH);
  delayMicroseconds(10);
  digitalWrite(trigPin, LOW);
  
  // Read the echo pin, returns the sound wave travel time in microseconds
  duration = pulseIn(echoPin, HIGH);
  
  // Calculate the distance
  distance = duration * 0.034 / 2; // Speed of sound wave divided by 2
  
  return distance;
}

void sendPhoto() {
  camera_fb_t * fb = esp_camera_fb_get();
  if (!fb) {
    Serial.println("Capture failed");
    return;
  }

  HTTPClient http;
  http.begin(serverUrl);
  http.addHeader("Content-Type", "image/jpeg");
  http.addHeader("X-API-Key", apiKey); // Attach the API security key for verification

  int res = http.POST(fb->buf, fb->len);
  if (res > 0) {
    Serial.printf("Upload result: %d\n", res);
    Serial.println(http.getString());
  } else {
    Serial.printf("Upload failed: %s\n", http.errorToString(res).c_str());
  }

  http.end();
  esp_camera_fb_return(fb);
}

void setup() {
  Serial.begin(115200);

  // Initialize ultrasonic sensor pins
  pinMode(trigPin, OUTPUT);
  pinMode(echoPin, INPUT);

  // Connect WiFi using config.h credentials
  WiFi.begin(ssid, password);
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  Serial.println("\nWiFi connected");

  startCamera();
  
  Serial.println("Ultrasonic sensor initialized");
  Serial.println("Monitoring for obstacles at 60cm or less...");
}

void loop() {
  // Read distance from ultrasonic sensor
  float currentDistance = readDistance();
  
  // Print distance for debugging
  Serial.printf("Distance: %.2f cm\n", currentDistance);
  
  // Check if obstacle is detected at 60cm or less
  if (currentDistance <= distanceThreshold && currentDistance > 0) {
    Serial.println("Obstacle detected! Capturing and sending photo...");
    sendPhoto();
    
    // Add a small delay to prevent multiple rapid captures
    delay(2000);
  }
  
  // Small delay between distance readings
  delay(100);
}
