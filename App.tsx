import { FormEvent, useEffect, useMemo, useState } from 'react';

type GeocodingResult = {
  id: number;
  name: string;
  latitude: number;
  longitude: number;
  country: string;
  admin1?: string;
};

type WeatherCodeMap = {
  text: string;
  icon: string;
};

type CurrentWeather = {
  temperature_2m: number;
  apparent_temperature: number;
  relative_humidity_2m: number;
  wind_speed_10m: number;
  weather_code: number;
  is_day: number;
};

type DailyWeather = {
  time: string[];
  weather_code: number[];
  temperature_2m_max: number[];
  temperature_2m_min: number[];
};

type HourlyWeather = {
  time: string[];
  temperature_2m: number[];
  weather_code: number[];
};

type WeatherResponse = {
  current: CurrentWeather;
  daily: DailyWeather;
  hourly: HourlyWeather;
};

const WEATHER_CODE_DESCRIPTION: Record<number, WeatherCodeMap> = {
  0: { text: 'Trời quang', icon: '☀️' },
  1: { text: 'Ít mây', icon: '🌤️' },
  2: { text: 'Mây rải rác', icon: '⛅' },
  3: { text: 'Nhiều mây', icon: '☁️' },
  45: { text: 'Sương mù', icon: '🌫️' },
  48: { text: 'Sương mù đóng băng', icon: '🌫️' },
  51: { text: 'Mưa phùn nhẹ', icon: '🌦️' },
  53: { text: 'Mưa phùn vừa', icon: '🌦️' },
  55: { text: 'Mưa phùn nặng hạt', icon: '🌧️' },
  61: { text: 'Mưa nhẹ', icon: '🌦️' },
  63: { text: 'Mưa vừa', icon: '🌧️' },
  65: { text: 'Mưa to', icon: '🌧️' },
  71: { text: 'Tuyết nhẹ', icon: '🌨️' },
  73: { text: 'Tuyết vừa', icon: '🌨️' },
  75: { text: 'Tuyết dày', icon: '❄️' },
  80: { text: 'Mưa rào nhẹ', icon: '🌦️' },
  81: { text: 'Mưa rào vừa', icon: '🌧️' },
  82: { text: 'Mưa rào mạnh', icon: '⛈️' },
  95: { text: 'Dông', icon: '⛈️' },
  96: { text: 'Dông kèm mưa đá nhẹ', icon: '⛈️' },
  99: { text: 'Dông kèm mưa đá mạnh', icon: '⛈️' }
};

const formatDay = (dateString: string) =>
  new Date(dateString).toLocaleDateString('vi-VN', { weekday: 'short', day: '2-digit', month: '2-digit' });

const formatHour = (dateString: string) =>
  new Date(dateString).toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });

const weatherText = (code: number) => WEATHER_CODE_DESCRIPTION[code] ?? { text: 'Không xác định', icon: '❔' };

export default function App() {
  const [query, setQuery] = useState('Hà Nội');
  const [location, setLocation] = useState<GeocodingResult | null>(null);
  const [weather, setWeather] = useState<WeatherResponse | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const loadWeather = async (cityName: string) => {
    setLoading(true);
    setError(null);

    try {
      const geoRes = await fetch(
        `https://geocoding-api.open-meteo.com/v1/search?name=${encodeURIComponent(cityName)}&count=1&language=vi&format=json`
      );

      if (!geoRes.ok) {
        throw new Error('Không thể tìm kiếm địa điểm.');
      }

      const geoData: { results?: GeocodingResult[] } = await geoRes.json();
      const firstResult = geoData.results?.[0];

      if (!firstResult) {
        throw new Error('Không tìm thấy địa điểm, vui lòng thử lại.');
      }

      setLocation(firstResult);

      const weatherRes = await fetch(
        `https://api.open-meteo.com/v1/forecast?latitude=${firstResult.latitude}&longitude=${firstResult.longitude}&current=temperature_2m,apparent_temperature,relative_humidity_2m,weather_code,is_day,wind_speed_10m&hourly=temperature_2m,weather_code&daily=weather_code,temperature_2m_max,temperature_2m_min&timezone=auto&forecast_days=7`
      );

      if (!weatherRes.ok) {
        throw new Error('Không thể tải dữ liệu thời tiết.');
      }

      const weatherData: WeatherResponse = await weatherRes.json();
      setWeather(weatherData);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Đã có lỗi xảy ra.');
      setWeather(null);
      setLocation(null);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    void loadWeather('Hà Nội');
  }, []);

  const onSearch = async (event: FormEvent) => {
    event.preventDefault();
    if (!query.trim()) {
      setError('Vui lòng nhập tên thành phố.');
      return;
    }

    await loadWeather(query.trim());
  };

  const nextHours = useMemo(() => {
    if (!weather) return [];

    const currentIndex = weather.hourly.time.findIndex((item) => item === weather.hourly.time[0]);
    const startIndex = currentIndex < 0 ? 0 : currentIndex;
    const endIndex = Math.min(startIndex + 12, weather.hourly.time.length);

    return weather.hourly.time.slice(startIndex, endIndex).map((time, index) => ({
      time,
      temp: weather.hourly.temperature_2m[startIndex + index],
      code: weather.hourly.weather_code[startIndex + index]
    }));
  }, [weather]);

  return (
    <main className="app">
      <section className="weather-container">
        <header className="header">
          <h1>🌦️ Thời Tiết Việt</h1>
          <p>Tra cứu thời tiết nhanh, trực quan và hoàn toàn bằng tiếng Việt.</p>
        </header>

        <form className="search-form" onSubmit={onSearch}>
          <input
            type="text"
            value={query}
            onChange={(event) => setQuery(event.target.value)}
            placeholder="Nhập thành phố (VD: Đà Nẵng, TP. Hồ Chí Minh...)"
            aria-label="Tên thành phố"
          />
          <button type="submit" disabled={loading}>{loading ? 'Đang tải...' : 'Tìm kiếm'}</button>
        </form>

        {error && <div className="error-box">⚠️ {error}</div>}

        {weather && location && (
          <>
            <article className="current-card">
              <div>
                <h2>{location.name}, {location.admin1 ? `${location.admin1}, ` : ''}{location.country}</h2>
                <p className="subtitle">{weatherText(weather.current.weather_code).text}</p>
              </div>
              <div className="current-temp">
                <span className="icon">{weatherText(weather.current.weather_code).icon}</span>
                <strong>{Math.round(weather.current.temperature_2m)}°C</strong>
              </div>
            </article>

            <section className="metrics-grid">
              <div><span>Cảm giác như</span><strong>{Math.round(weather.current.apparent_temperature)}°C</strong></div>
              <div><span>Độ ẩm</span><strong>{weather.current.relative_humidity_2m}%</strong></div>
              <div><span>Gió</span><strong>{weather.current.wind_speed_10m} km/h</strong></div>
              <div><span>Ban ngày/đêm</span><strong>{weather.current.is_day ? 'Ban ngày' : 'Ban đêm'}</strong></div>
            </section>

            <section>
              <h3>Dự báo theo giờ (12 giờ tới)</h3>
              <div className="hourly-list">
                {nextHours.map((hour) => (
                  <div key={hour.time} className="hour-item">
                    <span>{formatHour(hour.time)}</span>
                    <span>{weatherText(hour.code).icon}</span>
                    <strong>{Math.round(hour.temp)}°</strong>
                  </div>
                ))}
              </div>
            </section>

            <section>
              <h3>Dự báo 7 ngày</h3>
              <div className="daily-list">
                {weather.daily.time.map((date, index) => (
                  <div key={date} className="day-item">
                    <span>{formatDay(date)}</span>
                    <span>{weatherText(weather.daily.weather_code[index]).icon} {weatherText(weather.daily.weather_code[index]).text}</span>
                    <strong>{Math.round(weather.daily.temperature_2m_max[index])}° / {Math.round(weather.daily.temperature_2m_min[index])}°</strong>
                  </div>
                ))}
              </div>
            </section>
          </>
        )}
      </section>
    </main>
  );
}
