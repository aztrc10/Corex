<?php

namespace Database\Seeders;

use App\Models\Pattern;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PatternSeeder extends Seeder
{
    /**
     * Tier 4 holds only competitive techniques. `docs/pattern-catalog.md` explains the selection.
     *
     * @var array<int, array<int, array{name: string, description: string}>>
     */
    private array $tiers = [
        1 => [
            ['name' => 'HashMap / HashSet', 'description' => 'Guardar datos para encontrarlos al instante después, sin recorrer toda la lista. Útil cuando necesitas saber si algo ya apareció antes, contar cuántas veces se repite algo, o agrupar elementos parecidos.'],
            ['name' => 'Two Pointers', 'description' => 'Recorrer una lista ordenada con dos posiciones que se mueven una hacia la otra (o juntas), en vez de comparar cada elemento con todos los demás. Útil para encontrar parejas de números, verificar si un texto se lee igual al revés, o separar una lista en dos grupos.'],
            ['name' => 'Sliding Window', 'description' => 'Revisar un tramo continuo de una lista o texto que se va agrandando o achicando, sin volver a revisar desde cero cada vez. Útil para encontrar el tramo más largo, más corto o con mejor resultado dentro de una secuencia.'],
            ['name' => 'BFS / DFS', 'description' => 'Dos formas de recorrer una estructura conectada (como un árbol o un mapa de conexiones), explorando "por niveles" (BFS) o "yendo lo más profundo posible antes de regresar" (DFS). Útil para encontrar caminos, contar grupos conectados, o explorar cuadrículas tipo mapa.'],
            ['name' => 'Binary Search', 'description' => 'Encontrar algo en una lista ordenada partiendo el espacio de búsqueda a la mitad en cada paso, en vez de revisar uno por uno. Útil para ubicar un valor, encontrar la primera posición que es mayor o igual a otro, o buscar en una lista ordenada que fue rotada.'],
            ['name' => 'Dynamic Programming', 'description' => 'Resolver un problema guardando la respuesta de cada paso para no recalcularla, cuando la respuesta en la posición i sale de las respuestas de posiciones anteriores. Útil para contar las formas de subir una escalera, elegir qué casas robar sin tomar dos seguidas, o el mínimo de monedas para pagar un monto.'],
            ['name' => 'Backtracking', 'description' => 'Probar una posible solución paso a paso, y si en algún punto ves que no va a funcionar, regresar y probar otro camino. Útil para generar todas las combinaciones o formas posibles de armar algo, respetando ciertas reglas.'],
            ['name' => 'Sorting', 'description' => 'Ordenar los datos primero, porque con el orden correcto la solución se vuelve un simple recorrido. Útil cuando importa el orden relativo: comparar vecinos, emparejar elementos, o definir tu propia regla para decidir qué va antes.'],
            ['name' => 'Linked List Manipulation', 'description' => 'Cambiar los enlaces entre los nodos de una lista enlazada para darle la vuelta, unir dos listas o reacomodar sus partes, sin crear una lista nueva. Útil cuando hay que mover nodos de lugar con cuidado de no perder ninguno.'],
            ['name' => 'Binary Tree Recursion', 'description' => 'Resolver un problema de árbol preguntándole lo mismo a cada hijo y combinando sus respuestas en el nodo. Útil para calcular la altura de un árbol, comprobar si es un árbol de búsqueda válido, o encontrar el ancestro común de dos nodos.'],
        ],
        2 => [
            ['name' => 'Stack / Monotonic Stack', 'description' => 'Guardar elementos en una pila (el último que entra es el primero que sale) manteniéndolos en cierto orden, para comparar cada nuevo elemento con los anteriores de forma eficiente. Útil para encontrar "el siguiente mayor" de cada elemento, verificar que los paréntesis de un texto estén bien balanceados, o resolver problemas de barras/alturas.'],
            ['name' => 'Merge Intervals', 'description' => 'Juntar rangos (de tiempo, números, etc.) que se traslapan entre sí en uno solo. Útil para problemas de horarios que chocan, reservar salas, o programar tareas sin conflictos.'],
            ['name' => 'Top K (Heap)', 'description' => 'Encontrar los "K" elementos más grandes o más pequeños de un grupo usando un montón (heap), sin tener que ordenar toda la lista completa. Útil para encontrar el tercer número más grande, los elementos más frecuentes, o tomar una y otra vez la mejor opción disponible.'],
            ['name' => 'Prefix Sum', 'description' => 'Calcular por adelantado las sumas acumuladas de una lista, para poder responder "¿cuánto suma este tramo?" al instante después, sin sumar de nuevo cada vez. Útil para sumas de rangos o encontrar tramos que sumen un valor específico.'],
            ['name' => 'Greedy', 'description' => 'En cada paso, tomar la opción que parece mejor en ese momento, confiando en que esas decisiones locales llevan a la mejor solución general. Útil en problemas de saltos, programar tareas, o repartir recursos limitados.'],
            ['name' => 'Fast & Slow Pointers', 'description' => 'Recorrer una lista enlazada con dos punteros que avanzan a distinta velocidad (uno rápido, uno lento). Útil para detectar si una lista tiene un ciclo (se repite sin terminar), encontrar el elemento de en medio, o hallar un número duplicado.'],
            ['name' => 'Binary Search on Answer', 'description' => 'Adivinar la respuesta con búsqueda binaria cuando es fácil comprobar si un valor "alcanza": si X funciona, cualquier valor mayor también. Útil en problemas de "el mínimo X tal que…" o "el máximo X tal que…", como la velocidad mínima para terminar a tiempo.'],
            ['name' => 'Sweep Line / Difference Array', 'description' => 'Procesar eventos en orden (inicios y finales) o aplicar muchas sumas a tramos de una lista marcando solo sus extremos. Útil para saber cuántas cosas se traslapan en un momento, o actualizar muchos tramos de una sola vez.'],
            ['name' => 'Knapsack DP', 'description' => 'Programación dinámica para elegir objetos con un límite de capacidad: cada objeto se toma o no (o se puede tomar varias veces). Útil para el problema de la mochila, saber si un subconjunto suma un valor, o contar las formas de dar cambio.'],
            ['name' => '2D DP', 'description' => 'Programación dinámica con dos índices: por ejemplo, una posición en cada uno de dos textos, o una fila y una columna de una cuadrícula. Útil para la subsecuencia común más larga, la distancia de edición entre dos palabras, o contar caminos en una cuadrícula.'],
            ['name' => 'Divisibility & Primes', 'description' => 'Trabajar con divisores y números primos: máximo común divisor, mínimo común múltiplo, la criba para encontrar primos y la descomposición en factores. Útil cuando el problema habla de múltiplos, divisores o números primos.'],
            ['name' => 'Modular Arithmetic', 'description' => 'Hacer las cuentas "módulo" un número (casi siempre 10⁹+7) para que los resultados enormes no se desborden: sumar, multiplicar, elevar a potencias rápido y dividir con el inverso modular. Útil cuando el enunciado pide la respuesta módulo algo.'],
            ['name' => 'Invariants & Parity', 'description' => 'Encontrar algo que no cambia sin importar qué operaciones hagas (una suma, la paridad, un residuo) para decidir si un estado se puede alcanzar. Útil en problemas de "¿es posible llegar a…?" con operaciones que se repiten, y para construir una respuesta.'],
        ],
        3 => [
            ['name' => 'Topological Sort', 'description' => 'Ordenar tareas que dependen unas de otras, de modo que ninguna se haga antes que la tarea de la que depende. Útil en problemas de "esto debe pasar antes que aquello" (como planear en qué orden tomar materias).'],
            ['name' => 'Union-Find', 'description' => 'Llevar el control de qué elementos están conectados entre sí dentro de un grupo que va cambiando, uniendo grupos sobre la marcha. Útil para saber si dos elementos pertenecen al mismo grupo conectado.'],
            ['name' => 'Trie', 'description' => 'Una estructura en forma de árbol pensada para guardar palabras letra por letra, compartiendo el inicio entre palabras parecidas. Útil para autocompletado o buscar rápidamente palabras que empiecen con cierto prefijo.'],
            ['name' => 'Bit Manipulation', 'description' => 'Resolver problemas trabajando directamente con los bits (ceros y unos) que forman un número. Útil para trucos con operaciones a nivel de bits o contar cuántos bits están "encendidos".'],
            ['name' => 'Two Heaps', 'description' => 'Mantener dos montones (uno con los valores más chicos, otro con los más grandes) balanceados entre sí. Útil para calcular la mediana de datos que van llegando de forma continua, sin tener que reordenar todo cada vez.'],
            ['name' => 'K-way Merge', 'description' => 'Combinar varias listas ya ordenadas en una sola lista ordenada, de forma eficiente. Útil cuando tienes varias fuentes de datos ordenadas y necesitas mezclarlas en una sola secuencia también ordenada.'],
            ['name' => 'Monotonic Queue', 'description' => 'Una cola de dos extremos que mantiene sus valores ordenados, para conocer el máximo o el mínimo de una ventana que se desliza sin recalcularlo cada vez. Útil para el máximo de cada ventana de tamaño K en tiempo lineal.'],
            ['name' => 'Shortest Paths', 'description' => 'Encontrar el camino más barato en un grafo cuyas conexiones tienen un costo, con algoritmos como Dijkstra, BFS 0-1, Bellman-Ford o Floyd-Warshall. Útil para rutas de menor costo o de menor tiempo entre lugares.'],
            ['name' => 'Minimum Spanning Tree', 'description' => 'Conectar todos los puntos de un grafo con el menor costo total, sin formar ciclos (algoritmos de Kruskal o Prim). Útil para tender redes, carreteras o cables al menor precio.'],
            ['name' => 'Tree DP', 'description' => 'Programación dinámica sobre un árbol: cada nodo calcula su respuesta a partir de las de sus hijos (y a veces se vuelve a calcular tomando otro nodo como raíz). Útil para el conjunto independiente más grande, el diámetro de un árbol, o sumas de distancias.'],
            ['name' => 'Bitmask DP', 'description' => 'Programación dinámica donde el estado es un subconjunto de hasta unos 20 elementos, guardado como los bits de un número. Útil para visitar todos los lugares una sola vez (el agente viajero) o asignar tareas a personas.'],
            ['name' => 'Interval DP', 'description' => 'Programación dinámica sobre tramos [l, r]: la respuesta de un tramo se arma combinando las de tramos más pequeños dentro de él. Útil para reventar globos, juntar montones con el menor costo, o juegos donde se toma de los extremos.'],
            ['name' => 'Fenwick Tree', 'description' => 'Un arreglo especial (árbol de Fenwick o BIT) que permite cambiar un valor y consultar la suma de un prefijo en tiempo logarítmico. Útil para sumas de rangos con actualizaciones o contar inversiones.'],
            ['name' => 'Segment Tree', 'description' => 'Un árbol que guarda la respuesta de cada tramo de un arreglo (el mínimo, la suma o cualquier combinación) y la actualiza cuando cambia un valor. Útil para responder muchas consultas de rango mientras los datos cambian.'],
            ['name' => 'Combinatorics', 'description' => 'Contar de cuántas formas se puede armar algo sin enumerarlas: combinaciones módulo un primo, estrellas y barras, inclusión-exclusión. Útil cuando la respuesta es "¿de cuántas maneras…?" y es demasiado grande para probar una por una.'],
            ['name' => 'String Hashing', 'description' => 'Convertir cada fragmento de un texto en un número (hash) para comparar dos fragmentos al instante. Útil para buscar fragmentos repetidos, contar subcadenas distintas, o comparar muchos pedazos de texto.'],
            ['name' => 'KMP / Z-function', 'description' => 'Precalcular cuánto coincide cada parte de un texto con su propio inicio, para buscar un patrón en tiempo lineal. Útil para encontrar todas las apariciones de una palabra, o los bordes y periodos de una cadena.'],
        ],
        4 => [
            ['name' => 'Lazy Segment Tree', 'description' => 'Un árbol de segmentos que aplaza las actualizaciones de rango y solo las aplica cuando hace falta. Útil cuando hay que sumar o asignar valores a tramos enteros y, a la vez, consultar tramos.'],
            ['name' => 'Binary Lifting / LCA', 'description' => 'Guardar para cada nodo de un árbol su ancestro a 1, 2, 4, 8… pasos, para subir por el árbol en tiempo logarítmico. Útil para el k-ésimo ancestro, el ancestro común más bajo (LCA) y las distancias entre nodos.'],
            ['name' => 'Digit DP', 'description' => 'Programación dinámica que construye un número dígito por dígito, recordando si ya quedó por debajo del límite. Útil para contar cuántos números entre L y R cumplen una propiedad de sus dígitos.'],
            ['name' => 'Game Theory', 'description' => 'Analizar juegos de dos jugadores que juegan perfecto, marcando cada estado como ganador o perdedor (Nim, números de Grundy). Útil para decidir quién gana un juego por turnos.'],
            ['name' => 'Meet in the Middle', 'description' => 'Partir el problema en dos mitades, resolver cada una por fuerza bruta y combinar los resultados (ordenando y con búsqueda binaria). Útil cuando hay unos 40 elementos: demasiados para probar todo, pero la mitad sí se puede.'],
            ['name' => 'Max Flow / Matching', 'description' => 'Calcular cuánto "flujo" puede pasar por una red con capacidades, o el emparejamiento más grande entre dos grupos. Útil para caminos que no comparten conexiones, asignaciones y emparejamientos.'],
            ['name' => 'SCC / 2-SAT', 'description' => 'Encontrar los grupos de un grafo dirigido donde todos se alcanzan entre sí (componentes fuertemente conexas) y usarlos para resolver restricciones de verdadero o falso (2-SAT). Útil también para encontrar conexiones críticas en una red.'],
            ['name' => 'Computational Geometry', 'description' => 'Resolver problemas de puntos, segmentos y polígonos con el producto cruz: de qué lado queda un punto, si dos segmentos se cruzan, la envolvente convexa. Útil cuando el enunciado trae coordenadas.'],
            ['name' => 'Matrix Exponentiation', 'description' => 'Escribir una recurrencia lineal como una matriz y elevarla a una potencia enorme con exponenciación rápida. Útil para el n-ésimo término de una recurrencia cuando n es gigantesco (por ejemplo 10¹⁸).'],
            ['name' => 'Sqrt Decomposition / Mo\'s', 'description' => 'Dividir el arreglo en bloques de tamaño √n, o reordenar las consultas (algoritmo de Mo), cuando ninguna estructura combina bien las respuestas. Útil para muchas consultas de rango que se pueden responder fuera de orden, como contar valores distintos.'],
            ['name' => 'Probability & Expected Value', 'description' => 'Calcular probabilidades y valores esperados con programación dinámica, muchas veces dando la respuesta como p·q⁻¹ módulo un primo. Útil para el número esperado de pasos o la probabilidad de terminar en cierto estado.'],
        ],
    ];

    public function run(): void
    {
        foreach ($this->tiers as $tier => $patterns) {
            foreach ($patterns as $index => $data) {
                Pattern::updateOrCreate(
                    ['slug' => Str::slug($data['name'])],
                    [
                        'name' => $data['name'],
                        'description' => $data['description'],
                        'tier' => $tier,
                        'sort_order' => $index,
                    ],
                );
            }
        }
    }
}
