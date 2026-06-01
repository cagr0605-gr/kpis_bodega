-- ================================================================
-- Módulo de Indicadores - Tablas
-- Ejecutar en phpMyAdmin (Base: pruebas)
-- ================================================================

-- 1. Tabla de configuración de indicadores
CREATE TABLE IF NOT EXISTS bodega_kpis_indicadores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    descripcion TEXT,
    objetivo TEXT,
    proceso VARCHAR(100) DEFAULT 'Bodega',
    tipo VARCHAR(100) DEFAULT 'Efectividad',
    grupo VARCHAR(100) DEFAULT 'Resultado',
    perspectiva VARCHAR(100) DEFAULT 'Procesos Internos',
    periodo VARCHAR(50) DEFAULT 'Mensual',
    fuente_informacion TEXT,
    responsable VARCHAR(255),
    autorizados TEXT,
    unidad_medida VARCHAR(50) DEFAULT '%',
    formula TEXT,
    meta_verde DECIMAL(10,2) COMMENT 'Valor mínimo para verde',
    meta_amarilla_min DECIMAL(10,2) COMMENT 'Valor mínimo para amarillo',
    meta_amarilla_max DECIMAL(10,2) COMMENT 'Valor máximo para amarillo',
    orden INT DEFAULT 0,
    estado CHAR(1) DEFAULT 'A',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Tabla de resultados mensuales por indicador
CREATE TABLE IF NOT EXISTS bodega_kpis_resultados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_indicador INT NOT NULL,
    anio INT NOT NULL,
    mes INT NOT NULL,
    valor DECIMAL(10,2) COMMENT 'Resultado numérico del indicador',
    conteos_programados INT DEFAULT NULL COMMENT 'Para indicador 1: conteos programados',
    conteos_realizados INT DEFAULT NULL COMMENT 'Para indicador 1: conteos realizados',
    estado CHAR(1) DEFAULT NULL COMMENT 'V=Verde, A=Amarillo, R=Rojo',
    observacion TEXT COMMENT 'Análisis / observación del resultado',
    analizado_por VARCHAR(255) DEFAULT NULL COMMENT 'Quién hizo el análisis',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_indicador) REFERENCES bodega_kpis_indicadores(id) ON DELETE CASCADE,
    UNIQUE KEY uk_indicador_mes_anio (id_indicador, anio, mes)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- Datos iniciales: Los 2 indicadores de bodega
-- ================================================================

INSERT INTO bodega_kpis_indicadores (nombre, descripcion, objetivo, tipo, grupo, perspectiva, periodo, fuente_informacion, responsable, autorizados, unidad_medida, formula, meta_verde, meta_amarilla_min, meta_amarilla_max, orden) VALUES
(
    'Cumplimiento del Conteo Cíclico',
    'Mide el porcentaje de cumplimiento de las actividades de control y verificación de inventario ejecutadas frente a las programadas en el periodo.',
    'Realizar seguimiento y control al inventario, con el fin de mitigar faltantes y garantizar la disponibilidad y concordancia de la información registrada en el sistema.',
    'Efectividad',
    'Resultado',
    'Procesos Internos',
    'Mensual',
    'Archivo Excel - SAP',
    'Hugo Alberto Torres Villamizar',
    'Hugo Alberto Torres Villamizar\nJosé Luis Díaz Camacho\nMónica Yael Hernandez Caballero',
    '%',
    '((Conteos realizados) / (Conteos programados)) * 100',
    100.00,
    70.00,
    99.99,
    1
),
(
    'Precisión de Inventario',
    'Mide el nivel de exactitud y concordancia entre el inventario físico y el registrado en el sistema.',
    'Realizar seguimiento y control al inventario, con el fin de mitigar faltantes y garantizar la disponibilidad y concordancia de la información registrada en el sistema.',
    'Efectividad',
    'Resultado',
    'Procesos Internos',
    'Mensual',
    'Archivo Excel - SAP',
    'Hugo Alberto Torres Villamizar',
    'Hugo Alberto Torres Villamizar\nJosé Luis Díaz Camacho\nMónica Yael Hernandez Caballero',
    '%',
    '(1 - ABS(Físico - Sistema) / Sistema) * 100',
    90.00,
    70.00,
    89.99,
    2
);
