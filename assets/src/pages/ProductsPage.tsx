import * as React from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { toast } from 'sonner';
import { Plus, Edit, Trash2, Search, PlusCircle, MinusCircle } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../components/ui/Table';
import { Badge } from '../components/ui/Badge';
import { Modal } from '../components/ui/Modal';
import { api } from '../services/api';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import * as z from 'zod';
import { PermissionGate } from '../components/auth/PermissionGate';

const productSchema = z.object({
  name: z.string().min(1, 'Le nom est requis'),
  brand: z.string().optional(),
  model: z.string().optional(),
  description: z.string().optional(),
  price: z.union([z.string(), z.number()]).transform((val) => String(val)),
  quantity: z.number().min(0, 'La quantité doit être positive'),
});

type ProductFormData = z.infer<typeof productSchema>;

type StockMovementFormData = {
  quantity: number;
};

const ProductsPage = () => {
  const [searchTerm, setSearchTerm] = React.useState('');
  const [isProductModalOpen, setIsProductModalOpen] = React.useState(false);
  const [isStockModalOpen, setIsStockModalOpen] = React.useState(false);
  const [editingProduct, setEditingProduct] = React.useState<any>(null);
  const [stockProduct, setStockProduct] = React.useState<any>(null);
  const [stockOperation, setStockOperation] = React.useState<'add' | 'remove' | null>(null);
  const queryClient = useQueryClient();

  const { data: products = [], isLoading } = useQuery({
    queryKey: ['products'],
    queryFn: () => api.getProducts(),
    initialData: [],
  });

  const createMutation = useMutation({
    mutationFn: (data: ProductFormData): Promise<any> => api.createProduct(data as any),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['products'] });
      toast.success('Produit créé avec succès');
      setIsProductModalOpen(false);
      reset();
    },
    onError: () => {
      toast.error('Erreur lors de la création du produit');
    },
  });

  const updateMutation = useMutation({
    mutationFn: ({ id, data }: { id: number; data: ProductFormData }): Promise<any> =>
      api.updateProduct(id, data as any),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['products'] });
      toast.success('Produit mis à jour avec succès');
      setIsProductModalOpen(false);
      setEditingProduct(null);
      reset();
    },
    onError: () => {
      toast.error('Erreur lors de la mise à jour du produit');
    },
  });

  const deleteMutation = useMutation({
    mutationFn: (id: number) => api.deleteProduct(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['products'] });
      toast.success('Produit supprimé avec succès');
    },
    onError: () => {
      toast.error('Erreur lors de la suppression du produit');
    },
  });

  const addStockMutation = useMutation({
    mutationFn: ({ productId, quantity }: { productId: number; quantity: number }) =>
      api.addStock(productId, quantity),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['products'] });
      toast.success('Stock ajouté avec succès');
      setIsStockModalOpen(false);
      setStockProduct(null);
      setStockOperation(null);
      resetStockForm();
    },
    onError: () => {
      toast.error('Erreur lors de l\'ajout du stock');
    },
  });

  const removeStockMutation = useMutation({
    mutationFn: ({ productId, quantity }: { productId: number; quantity: number }) =>
      api.removeStock(productId, quantity),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['products'] });
      toast.success('Stock retiré avec succès');
      setIsStockModalOpen(false);
      setStockProduct(null);
      setStockOperation(null);
      resetStockForm();
    },
    onError: () => {
      toast.error('Erreur lors du retrait du stock');
    },
  });

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<ProductFormData>({
    resolver: zodResolver(productSchema),
  });

  const {
    register: registerStock,
    handleSubmit: handleStockSubmit,
    reset: resetStockForm,
    formState: { errors: stockErrors },
  } = useForm<StockMovementFormData>({
    defaultValues: { quantity: 1 },
  });

  React.useEffect(() => {
    if (editingProduct) {
      reset({
        name: editingProduct.name,
        brand: editingProduct.brand ?? '',
        model: editingProduct.model ?? '',
        description: editingProduct.description ?? '',
        price: editingProduct.price ?? '0',
        quantity: editingProduct.quantity ?? 0,
      });
    }
  }, [editingProduct, reset]);

  const onProductSubmit = (data: ProductFormData) => {
    if (editingProduct) {
      updateMutation.mutate({ id: editingProduct.id, data });
    } else {
      createMutation.mutate(data);
    }
  };

  const onStockSubmit = (data: StockMovementFormData) => {
    if (stockProduct && stockOperation) {
      if (stockOperation === 'add') {
        addStockMutation.mutate({ productId: stockProduct.id, quantity: data.quantity });
      } else {
        removeStockMutation.mutate({ productId: stockProduct.id, quantity: data.quantity });
      }
    }
  };

  const handleEdit = (product: any) => {
    setEditingProduct(product);
    setIsProductModalOpen(true);
  };

  const handleDelete = (id: number) => {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce produit ?')) {
      deleteMutation.mutate(id);
    }
  };

  const handleAdd = () => {
    setEditingProduct(null);
    reset();
    setIsProductModalOpen(true);
  };

  const handleAddStock = (product: any) => {
    setStockProduct(product);
    setStockOperation('add');
    setIsStockModalOpen(true);
  };

  const handleRemoveStock = (product: any) => {
    setStockProduct(product);
    setStockOperation('remove');
    setIsStockModalOpen(true);
  };

  const filteredProducts = Array.isArray(products)
    ? products.filter((product: any) =>
        product?.name?.toLowerCase().includes(searchTerm.toLowerCase()) ||
        product?.brand?.toLowerCase().includes(searchTerm.toLowerCase()) ||
        product?.model?.toLowerCase().includes(searchTerm.toLowerCase())
      )
    : [];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-100">Produits</h1>
          <p className="text-gray-400 mt-1">Gérez votre catalogue de produits</p>
        </div>
        <PermissionGate minimumRole="ROLE_AGENT">
          <Button onClick={handleAdd}>
            <Plus className="w-4 h-4 mr-2" />
            Nouveau produit
          </Button>
        </PermissionGate>
      </div>

      <Card>
        <CardHeader className="pb-3">
          <div className="flex items-center gap-4">
            <div className="relative flex-1 max-w-sm">
              <Search className="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-500" />
              <Input
                placeholder="Rechercher un produit..."
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                className="pl-10"
              />
            </div>
          </div>
        </CardHeader>
        <CardContent>
          {isLoading ? (
            <div className="space-y-4">
              {[...Array(5)].map((_, i) => (
                <div key={i} className="flex items-center gap-4 animate-pulse">
                  <div className="h-10 w-10 rounded-full bg-gray-700" />
                  <div className="space-y-2 flex-1">
                    <div className="h-4 bg-gray-700 rounded w-3/4" />
                    <div className="h-3 bg-gray-700 rounded w-1/2" />
                  </div>
                </div>
              ))}
            </div>
          ) : (
            <div className="rounded-lg border border-gray-700/50">
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Nom</TableHead>
                    <TableHead>Marque</TableHead>
                    <TableHead>Modèle</TableHead>
                    <TableHead>Prix</TableHead>
                    <TableHead>Quantité</TableHead>
                    <TableHead>Statut</TableHead>
                    <TableHead className="text-right">Actions</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {filteredProducts.map((product: any) => (
                    <TableRow key={product.id}>
                      <TableCell className="font-medium">{product.name}</TableCell>
                      <TableCell className="text-gray-400">{product.brand}</TableCell>
                      <TableCell className="text-gray-400">{product.model}</TableCell>
                      <TableCell>€{product.price}</TableCell>
                      <TableCell>{product.quantity}</TableCell>
                      <TableCell>
                        {product.quantity < 5 ? (
                          <Badge variant="warning">Stock Bas</Badge>
                        ) : (
                          <Badge variant="success">En Stock</Badge>
                        )}
                      </TableCell>
                      <TableCell className="text-right">
                      <div className="flex items-center justify-end gap-2">
                        <PermissionGate minimumRole="ROLE_AGENT">
                          <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => handleAddStock(product)}
                            title="Ajouter stock"
                          >
                            <PlusCircle className="w-4 h-4 text-emerald-400" />
                          </Button>
                          <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => handleRemoveStock(product)}
                            title="Retirer stock"
                            disabled={product.quantity <= 0}
                          >
                            <MinusCircle className="w-4 h-4 text-amber-400" />
                          </Button>
                          <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => handleEdit(product)}
                          >
                            <Edit className="w-4 h-4" />
                          </Button>
                          <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => handleDelete(product.id)}
                          >
                            <Trash2 className="w-4 h-4 text-red-400" />
                          </Button>
                        </PermissionGate>
                      </div>
                    </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </div>
          )}
        </CardContent>
      </Card>

      <Modal
        isOpen={isProductModalOpen}
        onClose={() => {
          setIsProductModalOpen(false);
          setEditingProduct(null);
        }}
        title={editingProduct ? 'Modifier le produit' : 'Nouveau produit'}
      >
        <form onSubmit={handleSubmit(onProductSubmit)} className="space-y-4">
          <Input
            label="Nom du produit"
            {...register('name')}
            error={errors.name?.message}
          />
          <div className="grid grid-cols-2 gap-4">
            <Input
              label="Marque"
              {...register('brand')}
              error={errors.brand?.message}
            />
            <Input
              label="Modèle"
              {...register('model')}
              error={errors.model?.message}
            />
          </div>
          <Input
            label="Description"
            {...register('description')}
            error={errors.description?.message}
          />
          <div className="grid grid-cols-2 gap-4">
            <Input
              label="Prix (€)"
              step="0.01"
              {...register('price')}
              error={errors.price?.message}
            />
            <Input
              type="number"
              label="Quantité"
              {...register('quantity', { valueAsNumber: true })}
              error={errors.quantity?.message}
            />
          </div>
          <div className="pt-4 flex gap-3 justify-end">
            <Button
              type="button"
              variant="outline"
              onClick={() => setIsProductModalOpen(false)}
            >
              Annuler
            </Button>
            <Button
              type="submit"
              isLoading={createMutation.isPending || updateMutation.isPending}
            >
              {editingProduct ? 'Mettre à jour' : 'Créer'}
            </Button>
          </div>
        </form>
      </Modal>

      <Modal
        isOpen={isStockModalOpen}
        onClose={() => {
          setIsStockModalOpen(false);
          setStockProduct(null);
          setStockOperation(null);
        }}
        title={
          stockOperation === 'add' ? 'Ajouter du stock' : 'Retirer du stock'
        }
      >
        <form onSubmit={handleStockSubmit(onStockSubmit)} className="space-y-4">
          <div className="text-gray-400">
            <p>Produit : <span className="text-gray-100 font-medium">{stockProduct?.name}</span></p>
            <p>Stock actuel : <span className="text-gray-100 font-medium">{stockProduct?.quantity}</span></p>
          </div>
          <Input
            type="number"
            label="Quantité"
            min="1"
            {...registerStock('quantity', { valueAsNumber: true })}
            error={stockErrors.quantity?.message}
          />
          <div className="pt-4 flex gap-3 justify-end">
            <Button
              type="button"
              variant="outline"
              onClick={() => setIsStockModalOpen(false)}
            >
              Annuler
            </Button>
            <Button
              type="submit"
              isLoading={addStockMutation.isPending || removeStockMutation.isPending}
            >
              {stockOperation === 'add' ? 'Ajouter' : 'Retirer'}
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};

export { ProductsPage };
