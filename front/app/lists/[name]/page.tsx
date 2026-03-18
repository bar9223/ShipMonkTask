'use client';

import { useState } from 'react';
import { use } from 'react';
import {
  Container, Typography, Box, Button, Card, CardContent, TextField,
  IconButton, Chip, Stack, CircularProgress, alpha, InputAdornment,
} from '@mui/material';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { sortedListApi } from '@/api/client';
import toast from 'react-hot-toast';
import { useRouter } from 'next/navigation';
import ArrowBackIcon from '@mui/icons-material/ArrowBack';
import CloseIcon from '@mui/icons-material/Close';
import AddIcon from '@mui/icons-material/Add';
import TagIcon from '@mui/icons-material/Tag';
import AbcIcon from '@mui/icons-material/Abc';
import SortIcon from '@mui/icons-material/Sort';
import InboxIcon from '@mui/icons-material/Inbox';

export default function ListDetailPage({ params }: { params: Promise<{ name: string }> }) {
  const { name: rawName } = use(params);
  const listName = decodeURIComponent(rawName);
  const [newValue, setNewValue] = useState('');
  const queryClient = useQueryClient();
  const router = useRouter();

  const { data: list, isLoading } = useQuery({
    queryKey: ['list', listName],
    queryFn: () => sortedListApi.getOne(listName),
  });

  const addMutation = useMutation({
    mutationFn: (value: number | string) => sortedListApi.addItem(listName, value),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['list', listName] });
      queryClient.invalidateQueries({ queryKey: ['lists'] });
      toast.success('Item added');
      setNewValue('');
    },
    onError: (err: any) => toast.error(err.response?.data?.error || 'Failed to add'),
  });

  const removeMutation = useMutation({
    mutationFn: (value: number | string) => sortedListApi.removeItem(listName, value),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['list', listName] });
      queryClient.invalidateQueries({ queryKey: ['lists'] });
      toast.success('Item removed');
    },
  });

  const handleAdd = () => {
    if (!newValue.trim()) return;
    const value = list?.valueType === 'int' ? parseInt(newValue, 10) : newValue;
    if (list?.valueType === 'int' && isNaN(value as number)) {
      toast.error('Enter a valid integer');
      return;
    }
    addMutation.mutate(value);
  };

  if (isLoading) {
    return (
      <Box sx={{ minHeight: '100vh', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
        <CircularProgress />
      </Box>
    );
  }

  if (!list) {
    return (
      <Container maxWidth="md" sx={{ py: 8, textAlign: 'center' }}>
        <Typography variant="h5" gutterBottom>List not found</Typography>
        <Button startIcon={<ArrowBackIcon />} onClick={() => router.push('/lists')}>Back to Lists</Button>
      </Container>
    );
  }

  const isInt = list.valueType === 'int';

  return (
    <Box sx={{ minHeight: '100vh' }}>
      {/* Header */}
      <Box sx={{
        background: isInt
          ? 'linear-gradient(135deg, #6C5CE7 0%, #A29BFE 100%)'
          : 'linear-gradient(135deg, #00B894 0%, #55EFC4 100%)',
        color: '#fff',
        pt: 4,
        pb: 5,
        px: 3,
        mb: -3,
      }}>
        <Container maxWidth="md">
          <Button
            startIcon={<ArrowBackIcon />}
            onClick={() => router.push('/lists')}
            sx={{ color: 'rgba(255,255,255,0.8)', mb: 2, '&:hover': { color: '#fff', background: 'rgba(255,255,255,0.1)' } }}
          >
            All Lists
          </Button>

          <Stack direction="row" alignItems="center" spacing={2}>
            <Box sx={{
              width: 48, height: 48, borderRadius: 2,
              display: 'flex', alignItems: 'center', justifyContent: 'center',
              background: 'rgba(255,255,255,0.2)',
            }}>
              {isInt ? <TagIcon sx={{ fontSize: 28 }} /> : <AbcIcon sx={{ fontSize: 28 }} />}
            </Box>
            <Box>
              <Typography variant="h4" sx={{ color: '#fff' }}>{list.name}</Typography>
              <Stack direction="row" spacing={1} sx={{ mt: 0.5 }}>
                <Chip
                  label={isInt ? 'Integer' : 'String'}
                  size="small"
                  sx={{ bgcolor: 'rgba(255,255,255,0.2)', color: '#fff', fontWeight: 600 }}
                />
                <Chip
                  label={`${list.items.length} item${list.items.length !== 1 ? 's' : ''}`}
                  size="small"
                  sx={{ bgcolor: 'rgba(255,255,255,0.2)', color: '#fff' }}
                />
              </Stack>
            </Box>
          </Stack>
        </Container>
      </Box>

      <Container maxWidth="md" sx={{ position: 'relative', zIndex: 1 }}>
        {/* Add item card */}
        <Card sx={{ mb: 3, overflow: 'visible' }}>
          <CardContent sx={{ p: 3 }}>
            <Box sx={{ display: 'flex', gap: 2, alignItems: 'flex-start' }}>
              <TextField
                fullWidth
                placeholder={isInt ? 'Type a number and press Enter...' : 'Type a string and press Enter...'}
                type={isInt ? 'number' : 'text'}
                value={newValue}
                onChange={(e) => setNewValue(e.target.value)}
                onKeyDown={(e) => e.key === 'Enter' && handleAdd()}
                InputProps={{
                  startAdornment: (
                    <InputAdornment position="start">
                      <SortIcon color="action" />
                    </InputAdornment>
                  ),
                }}
                sx={{
                  '& .MuiOutlinedInput-root': {
                    borderRadius: 2.5,
                    bgcolor: (t) => alpha(t.palette.primary.main, 0.03),
                  },
                }}
              />
              <Button
                variant="contained"
                onClick={handleAdd}
                disabled={addMutation.isPending || !newValue.trim()}
                sx={{ height: 56, minWidth: 56, borderRadius: 2.5, px: 3 }}
                startIcon={addMutation.isPending ? <CircularProgress size={18} color="inherit" /> : <AddIcon />}
              >
                Add
              </Button>
            </Box>
          </CardContent>
        </Card>

        {/* Items */}
        <Card>
          <CardContent sx={{ p: 3 }}>
            <Typography variant="h6" sx={{ mb: 2 }}>
              Sorted Items
            </Typography>

            {list.items.length === 0 ? (
              <Box sx={{ textAlign: 'center', py: 6 }}>
                <InboxIcon sx={{ fontSize: 56, color: 'text.disabled', mb: 1 }} />
                <Typography color="text.secondary">
                  Empty list. Add some {isInt ? 'numbers' : 'strings'} above.
                </Typography>
              </Box>
            ) : (
              <Box sx={{ display: 'flex', flexWrap: 'wrap', gap: 1 }}>
                {list.items.map((item, idx) => (
                  <Chip
                    key={`${item}-${idx}`}
                    label={String(item)}
                    onDelete={() => removeMutation.mutate(item)}
                    deleteIcon={<CloseIcon sx={{ fontSize: '16px !important' }} />}
                    sx={{
                      fontSize: '0.95rem',
                      height: 38,
                      px: 0.5,
                      borderRadius: 2,
                      bgcolor: (t) => alpha(isInt ? t.palette.primary.main : t.palette.secondary.main, 0.08),
                      color: isInt ? 'primary.dark' : 'secondary.dark',
                      fontWeight: 500,
                      border: '1px solid',
                      borderColor: (t) => alpha(isInt ? t.palette.primary.main : t.palette.secondary.main, 0.2),
                      '& .MuiChip-deleteIcon': {
                        color: 'text.disabled',
                        '&:hover': { color: 'error.main' },
                      },
                    }}
                  />
                ))}
              </Box>
            )}
          </CardContent>
        </Card>
      </Container>
    </Box>
  );
}
