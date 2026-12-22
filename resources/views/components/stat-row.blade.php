@props(['label'])

<tr>
    <th scope="row" class="w-1/2 py-2 pr-4 text-left font-semibold text-gray-700">{{ $label }}</th>
    <td class="py-2 text-gray-900">{{ $slot }}</td>
</tr>
