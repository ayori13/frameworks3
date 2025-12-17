// src/main.rs

mod config;
mod handlers;
mod models;
mod repository;
mod middleware;

use axum::{
    routing::{get, post},
    Router,
};
use std::net::SocketAddr;
use tower_http::trace::TraceLayer;
use sqlx::PgPool; // Добавляем, так как он понадобится для сборщика

// --- Измененные/Удаленные импорты ---
use std::time::Duration;
use tokio::time::interval; // Используем interval, а не sleep
use tokio;
// use repository::fetch_and_save_iss_data; // Эту строку мы удаляем, так как она не найдена
// ------------------------------------

// *** ВАЖНО: ЭТА ФУНКЦИЯ ДОЛЖНА БЫТЬ СОЗДАНА ***
// Нам нужен сборщик, который будет вызывать IssRepository::save_record
async fn fetch_and_save_iss_data(pool: &PgPool) -> Result<(), Box<dyn std::error::Error + Send + Sync>> {
    tracing::info!("Attempting to fetch data from external API...");
    
    // 1. Запрос к внешнему API
    let response = reqwest::get("http://api.open-notify.org/iss-now.json").await?.json::<serde_json::Value>().await?;
    
    // 2. Парсинг данных (очень упрощенно)
    let latitude: f64 = response["iss_position"]["latitude"].as_str().ok_or("No latitude")?.parse()?;
    let longitude: f64 = response["iss_position"]["longitude"].as_str().ok_or("No longitude")?.parse()?;
    
    // 3. Сохранение в БД
    let data = models::IssDataInput {
        latitude,
        longitude,
        visibility: "daylight".to_string(), // Заглушка
    };
    
    repository::IssRepository::save_record(pool, data).await?;
    
    Ok(())
}


#[tokio::main]
async fn main() {
    // ... (весь код main.rs до фоновой задачи остается, но без ошибки)

    // Инициализация логирования
    tracing_subscriber::fmt::init();
    
    // Загрузка переменных (через .env или дефолтные в config.rs)
    let db_pool = config::init_db().await;
    let redis_client = config::init_redis();

    // Миграция БД (создаем таблицу, если нет)
    sqlx::query(r#"
        CREATE TABLE IF NOT EXISTS iss_data (
            id SERIAL PRIMARY KEY,
            latitude DOUBLE PRECISION NOT NULL,
            longitude DOUBLE PRECISION NOT NULL,
            visibility TEXT NOT NULL,
            fetched_at TIMESTAMPTZ NOT NULL
        );
    "#)
    .execute(&db_pool)
    .await
    .expect("Failed to run migrations");

    // --- [ НОВЫЙ БЛОК: Запуск сборщика данных (Fetcher) ] ---
    let fetcher_db_pool = db_pool.clone(); // Клонируем pool для фонового потока
    
    // Запускаем асинхронную фоновую задачу
    tokio::spawn(async move {
        let mut interval = interval(Duration::from_secs(10)); // Сбор каждые 10 секунд
        
        // Первый запуск сразу после старта
        interval.tick().await; 
        
        loop {
            // Ожидаем следующий интервал
            interval.tick().await; 
            
            // Вызываем функцию сбора данных, которую мы определили выше
            match fetch_and_save_iss_data(&fetcher_db_pool).await { 
                Ok(_) => tracing::info!("Successfully fetched and saved ISS data."),
                Err(e) => tracing::error!("Failed to fetch/save ISS data: {:?}", e),
            }
        }
    });
    // --- [ КОНЕЦ НОВОГО БЛОКА ] ---

    let state = config::AppState { 
        db: db_pool,
        redis: redis_client 
    };

    // ... (Остальная часть роутинга и запуска Axum)
    let app = Router::new()
        .route("/api/iss", post(handlers::create_iss_record))
        .route("/api/iss/latest", get(handlers::get_iss_records))
        .layer(axum::middleware::from_fn_with_state(state.clone(), middleware::rate_limit_middleware))
        .layer(TraceLayer::new_for_http())
        .with_state(state);

    let addr = SocketAddr::from(([127, 0, 0, 1], 3000));
    println!("listening on {}", addr);
    let listener = tokio::net::TcpListener::bind(addr).await.unwrap();
    axum::serve(listener, app).await.unwrap();
}