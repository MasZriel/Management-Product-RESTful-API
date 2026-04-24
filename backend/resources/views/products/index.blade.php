<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Product</title>
    @vite('resources/css/app.css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
</head>

<body class="container max-w-full p-12">
    <div class="mb-4">
        <div class="w-full capitalize h-8 bg-gray-100 flex items-center justify-center striped-background">
        <span class="text-sm font-medium text-gray-600 w-32 truncate">
            Management Product
        </span>
        </div>
    </div>

    <div class=" relative mx-auto justify-center">
        <div class="absolute bg-gray-50 w-full h-20 rounded-2xl backdrop-blur-xs z-0"></div>
        <div class="flex relative z-12 justify-between items-center shadow-lg mb-12 border-2 rounded-2xl p-6">
            <div class="flex items-center space-x-12  ">
                <a href="{{ route('products.export.excel') }}" class="btn btn-success ">Export to Excel</a>
                <a href="{{ route('products.export.pdf') }}" class="btn btn-danger ">Export to PDF</a>
                <a href="{{ route('products.create') }}">Tambah</a>
            </div>
            <form action="{{ route('products.import.excel') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="form-group space-x-12">
                    <label for="file" class="custom-file-upload "><i class="fa fa-cloud-upload mr-2"></i>Import Excel File</label>
                    <input id="fileUpload" type="file" name="file" style="display:none;" class="form-control" >
                    <button type="submit" class="btn btn-primary">Import</button>
                </div>
            </form>
        </div>

        <table class="border-2 w-full">
            <thead class="bg-gray-200 rounded-sm shadow-amber-8002xl">
                <tr>
                    <th scope="col">IMAGE</th>
                    <th scope="col" class="text-left">TITLE</th>
                    <th scope="col" class="text-left">PRICE</th>
                    <th scope="col" class="text-left">STOCK</th>
                    <th scope="col">ACTIONS</th>
                </tr>
            </thead>

            <tbody >
                @forelse ($products as $product)
                    <tr class="border text-center border-b-black">
                        <td class="flex justify-center">
                            <img src="{{ asset('storage/products/' . $product->image) }}" width="100">
                        </td>
                        <td class="text-left " >{{ $product->title }}</td>
                        <td class="text-left">Rp{{ number_format($product->price, 2, ',', '.') }}</td>
                        <td class="text-left">{{ $product->stock }}</td>
                        <td class="text-center space-x-2">

                            <a href="{{ route('products.show', $product->id) }}" >Show</a>
                            <a href="{{ route('products.edit', $product->id) }}">Edit</a>

                            <form action="{{ route('products.destroy', $product->id) }}" method="POST"
                                style="display:inline" onsubmit="return confirm('Apakah anda yakin?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">Data Product Kosong</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-8">
            {{ $products->links() }}
        </div>
    </div>

</body>
<script>
    document.getElementById('fileUpload').addEventListener('change', function(event) {
        const fileName = event.target.files[0].name;
        this.previousElementSibling.innerText = fileName;
    });
</script>
</html>
