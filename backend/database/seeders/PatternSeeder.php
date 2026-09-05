<?php

namespace Database\Seeders;

use App\Models\Pattern;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PatternSeeder extends Seeder
{
    /**
     * @var array<int, array<int, array{name: string, description: string}>>
     */
    private array $tiers = [
        1 => [
            ['name' => 'HashMap / HashSet', 'description' => 'Guardar datos para encontrarlos al instante después, sin recorrer toda la lista. Útil cuando necesitas saber si algo ya apareció antes, contar cuántas veces se repite algo, o agrupar elementos parecidos.'],
            ['name' => 'Two Pointers', 'description' => 'Recorrer una lista ordenada con dos posiciones que se mueven una hacia la otra (o juntas), en vez de comparar cada elemento con todos los demás. Útil para encontrar parejas de números, verificar si un texto se lee igual al revés, o separar una lista en dos grupos.'],
            ['name' => 'Sliding Window', 'description' => 'Revisar un tramo continuo de una lista o texto que se va agrandando o achicando, sin volver a revisar desde cero cada vez. Útil para encontrar el tramo más largo, más corto o con mejor resultado dentro de una secuencia.'],
            ['name' => 'BFS / DFS', 'description' => 'Dos formas de recorrer una estructura conectada (como un árbol o un mapa de conexiones), explorando "por niveles" (BFS) o "yendo lo más profundo posible antes de regresar" (DFS). Útil para encontrar caminos, contar grupos conectados, o explorar cuadrículas tipo mapa.'],
            ['name' => 'Binary Search', 'description' => 'Encontrar algo en una lista ordenada partiendo el espacio de búsqueda a la mitad en cada paso, en vez de revisar uno por uno. Útil cuando los datos ya están ordenados y quieres encontrar un valor, o el mejor valor posible, muy rápido.'],
            ['name' => 'Dynamic Programming', 'description' => 'Resolver un problema grande guardando las respuestas de problemas más pequeños que se repiten, para no recalcularlas una y otra vez. Útil cuando un problema se puede dividir en partes parecidas entre sí (contar caminos posibles, encontrar el costo mínimo, comparar secuencias).'],
            ['name' => 'Backtracking', 'description' => 'Probar una posible solución paso a paso, y si en algún punto ves que no va a funcionar, regresar y probar otro camino. Útil para generar todas las combinaciones o formas posibles de armar algo, respetando ciertas reglas.'],
        ],
        2 => [
            ['name' => 'Stack / Monotonic Stack', 'description' => 'Guardar elementos en una pila (el último que entra es el primero que sale) manteniéndolos en cierto orden, para comparar cada nuevo elemento con los anteriores de forma eficiente. Útil para encontrar "el siguiente mayor" de cada elemento, verificar que los paréntesis de un texto estén bien balanceados, o resolver problemas de barras/alturas.'],
            ['name' => 'Merge Intervals', 'description' => 'Juntar rangos (de tiempo, números, etc.) que se traslapan entre sí en uno solo. Útil para problemas de horarios que chocan, reservar salas, o programar tareas sin conflictos.'],
            ['name' => 'Top K (Heap)', 'description' => 'Encontrar los "K" elementos más grandes o más pequeños de un grupo, sin tener que ordenar toda la lista completa. Útil para encontrar el tercer número más grande, los elementos más frecuentes, o llevar la mediana de datos que van llegando poco a poco.'],
            ['name' => 'Prefix Sum', 'description' => 'Calcular por adelantado las sumas acumuladas de una lista, para poder responder "¿cuánto suma este tramo?" al instante después, sin sumar de nuevo cada vez. Útil para sumas de rangos o encontrar tramos que sumen un valor específico.'],
            ['name' => 'Greedy', 'description' => 'En cada paso, tomar la opción que parece mejor en ese momento, confiando en que esas decisiones locales llevan a la mejor solución general. Útil en problemas de saltos, programar tareas, o repartir recursos limitados.'],
            ['name' => 'Fast & Slow Pointers', 'description' => 'Recorrer una lista enlazada con dos punteros que avanzan a distinta velocidad (uno rápido, uno lento). Útil para detectar si una lista tiene un ciclo (se repite sin terminar), encontrar el elemento de en medio, o hallar un número duplicado.'],
        ],
        3 => [
            ['name' => 'Topological Sort', 'description' => 'Ordenar tareas que dependen unas de otras, de modo que ninguna se haga antes que la tarea de la que depende. Útil en problemas de "esto debe pasar antes que aquello" (como planear en qué orden tomar materias).'],
            ['name' => 'Union-Find', 'description' => 'Llevar el control de qué elementos están conectados entre sí dentro de un grupo que va cambiando, uniendo grupos sobre la marcha. Útil para saber si dos elementos pertenecen al mismo grupo conectado.'],
            ['name' => 'Trie', 'description' => 'Una estructura en forma de árbol pensada para guardar palabras letra por letra, compartiendo el inicio entre palabras parecidas. Útil para autocompletado o buscar rápidamente palabras que empiecen con cierto prefijo.'],
            ['name' => 'Bit Manipulation', 'description' => 'Resolver problemas trabajando directamente con los bits (ceros y unos) que forman un número. Útil para trucos con operaciones a nivel de bits o contar cuántos bits están "encendidos".'],
            ['name' => 'Two Heaps', 'description' => 'Mantener dos montones (uno con los valores más chicos, otro con los más grandes) balanceados entre sí. Útil para calcular la mediana de datos que van llegando de forma continua, sin tener que reordenar todo cada vez.'],
            ['name' => 'K-way Merge', 'description' => 'Combinar varias listas ya ordenadas en una sola lista ordenada, de forma eficiente. Útil cuando tienes varias fuentes de datos ordenadas y necesitas mezclarlas en una sola secuencia también ordenada.'],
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
