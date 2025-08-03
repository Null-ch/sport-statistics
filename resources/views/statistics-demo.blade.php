<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Статистика спортивных матчей</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 30px;
        }
        .sport-section {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #fafafa;
        }
        .sport-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #444;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .stats-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .stats-card h3 {
            margin-top: 0;
            color: #555;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        .stat-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 5px 0;
        }
        .stat-label {
            font-weight: bold;
            color: #666;
        }
        .stat-value {
            color: #333;
        }
        .btn {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
        }
        .btn:hover {
            background: #0056b3;
        }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #545b62;
        }
        .loading {
            text-align: center;
            color: #666;
            font-style: italic;
        }
        .error {
            color: #dc3545;
            background: #f8d7da;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .success {
            color: #155724;
            background: #d4edda;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Статистика спортивных матчей</h1>
        
        <div class="sport-section">
            <div class="sport-title">🎾 Теннис</div>
            <div class="stats-grid">
                <div class="stats-card">
                    <h3>Общая статистика</h3>
                    <div id="tennis-general-stats" class="loading">Загрузка...</div>
                </div>
                <div class="stats-card">
                    <h3>Топ игроков по матчам</h3>
                    <div id="tennis-top-matches" class="loading">Загрузка...</div>
                </div>
                <div class="stats-card">
                    <h3>Топ игроков по победам</h3>
                    <div id="tennis-top-wins" class="loading">Загрузка...</div>
                </div>
            </div>
        </div>

        <div class="sport-section">
            <div class="sport-title">⚽ Футбол</div>
            <div class="stats-grid">
                <div class="stats-card">
                    <h3>Общая статистика</h3>
                    <div id="football-general-stats" class="loading">Загрузка...</div>
                </div>
                <div class="stats-card">
                    <h3>Топ игроков по матчам</h3>
                    <div id="football-top-matches" class="loading">Загрузка...</div>
                </div>
                <div class="stats-card">
                    <h3>Топ игроков по победам</h3>
                    <div id="football-top-wins" class="loading">Загрузка...</div>
                </div>
            </div>
        </div>

        <div class="sport-section">
            <div class="sport-title">🏀 Баскетбол</div>
            <div class="stats-grid">
                <div class="stats-card">
                    <h3>Общая статистика</h3>
                    <div id="basketball-general-stats" class="loading">Загрузка...</div>
                </div>
                <div class="stats-card">
                    <h3>Топ игроков по матчам</h3>
                    <div id="basketball-top-matches" class="loading">Загрузка...</div>
                </div>
                <div class="stats-card">
                    <h3>Топ игроков по победам</h3>
                    <div id="basketball-top-wins" class="loading">Загрузка...</div>
                </div>
            </div>
        </div>

        <div class="sport-section">
            <div class="sport-title">🏐 Волейбол</div>
            <div class="stats-grid">
                <div class="stats-card">
                    <h3>Общая статистика</h3>
                    <div id="volleyball-general-stats" class="loading">Загрузка...</div>
                </div>
                <div class="stats-card">
                    <h3>Топ игроков по матчам</h3>
                    <div id="volleyball-top-matches" class="loading">Загрузка...</div>
                </div>
                <div class="stats-card">
                    <h3>Топ игроков по победам</h3>
                    <div id="volleyball-top-wins" class="loading">Загрузка...</div>
                </div>
            </div>
        </div>

        <div style="text-align: center; margin-top: 30px;">
            <a href="/" class="btn btn-secondary">← Назад на главную</a>
        </div>
    </div>

    <script>
        // Функция для загрузки данных через API
        async function loadStats(sport, type, elementId) {
            try {
                const response = await fetch(`/api/statistics/${sport}/top-players?type=${type}`);
                const data = await response.json();
                
                const element = document.getElementById(elementId);
                
                if (data.success && data.data.players.length > 0) {
                    let html = '';
                    data.data.players.forEach((player, index) => {
                        html += `<div class="stat-item">
                            <span class="stat-label">${index + 1}. ${player.player_name}</span>
                            <span class="stat-value">${type === 'matches' ? player.matches_count + ' матчей' : player.win_rate + '%'}</span>
                        </div>`;
                    });
                    element.innerHTML = html;
                } else {
                    element.innerHTML = '<div class="error">Нет данных</div>';
                }
            } catch (error) {
                document.getElementById(elementId).innerHTML = '<div class="error">Ошибка загрузки данных</div>';
            }
        }

        // Функция для загрузки общей статистики
        async function loadGeneralStats(sport, elementId) {
            try {
                const response = await fetch('/api/statistics/sports');
                const data = await response.json();
                
                const element = document.getElementById(elementId);
                
                if (data.success && data.data[sport]) {
                    const stats = data.data[sport];
                    let html = '';
                    html += `<div class="stat-item">
                        <span class="stat-label">Всего матчей:</span>
                        <span class="stat-value">${stats.total_matches}</span>
                    </div>`;
                    html += `<div class="stat-item">
                        <span class="stat-label">Уникальных игроков:</span>
                        <span class="stat-value">${stats.total_players}</span>
                    </div>`;
                    if (stats.recent_activity && stats.recent_activity.last_match_date) {
                        html += `<div class="stat-item">
                            <span class="stat-label">Последний матч:</span>
                            <span class="stat-value">${new Date(stats.recent_activity.last_match_date).toLocaleDateString('ru-RU')}</span>
                        </div>`;
                    }
                    element.innerHTML = html;
                } else {
                    element.innerHTML = '<div class="error">Нет данных</div>';
                }
            } catch (error) {
                document.getElementById(elementId).innerHTML = '<div class="error">Ошибка загрузки данных</div>';
            }
        }

        // Загружаем данные при загрузке страницы
        document.addEventListener('DOMContentLoaded', function() {
            const sports = ['tennis', 'football', 'basketball', 'volleyball'];
            
            sports.forEach(sport => {
                // Загружаем общую статистику
                loadGeneralStats(sport, `${sport}-general-stats`);
                
                // Загружаем топ игроков по матчам
                loadStats(sport, 'matches', `${sport}-top-matches`);
                
                // Загружаем топ игроков по победам
                loadStats(sport, 'win_rate', `${sport}-top-wins`);
            });
        });
    </script>
</body>
</html> 