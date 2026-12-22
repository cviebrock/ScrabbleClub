@props(['label'])

<tr>
    <th scope="row" class="w-1/2 py-1.5 pr-4 text-left font-semibold text-gray-700">{{ $label }}</th>
    <td class="py-1.5 text-gray-900">{{ $slot }}</td>
</tr>
