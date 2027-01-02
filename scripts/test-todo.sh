#!/usr/bin/env bash
# Toda la suite repartida en cuatro partes, cada una con su base de datos.
# Uso: scripts/test-todo.sh [cuántas partes corren a la vez, 2 por defecto]
# Requiere las bases liceo_innovarte_testing, _2, _3 y _4. No correr dos veces a la vez.
set -u
cd "$(dirname "$0")/.."
parallel=${1:-2}

logs=$(mktemp -d)
declare -a buckets=("" "" "" "") load=(0 0 0 0)

# Reparto: los archivos con más pruebas primero, cada uno al proceso menos cargado.
while read -r count file; do
    min=0
    for i in 1 2 3; do (( load[i] < load[min] )) && min=$i; done
    # Esta prueba exige la base principal: siempre va en la primera parte.
    [[ $file == *ProjectStatusMigrationTest.php ]] && min=0
    buckets[min]+="$file "
    (( load[min] += count ))
done < <(find tests -name '*Test.php' | while read -r f; do
    printf '%s %s\n' "$(grep -cE 'function test|#\[Test\]|^(it|test)\(' "$f")" "$f"
done | sort -rn)

status=0
pids=()
for i in 0 1 2 3; do
    # No pasar del límite: la memoria no alcanza para cuatro a la vez.
    while (( $(jobs -rp | wc -l) >= parallel )); do sleep 5; done

    db=liceo_innovarte_testing
    (( i > 0 )) && db="${db}_$((i + 1))"
    # TEST_TOKEN separa también las carpetas de Storage::fake().
    DB_DATABASE="$db" TEST_TOKEN="$((i + 1))" php artisan test ${buckets[i]} > "$logs/$i.log" 2>&1 &
    pids+=($!)
done

for i in 0 1 2 3; do
    wait "${pids[i]}" || status=1
    echo "== proceso $((i + 1))"
    tail -n 5 "$logs/$i.log" | cut -c1-4000
done
echo "Registros completos en $logs"
exit $status
