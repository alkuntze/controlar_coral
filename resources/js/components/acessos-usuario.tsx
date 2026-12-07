import { Link } from '@inertiajs/react';
import { MonitorSmartphone } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index as logIndex } from '@/routes/atividades';

export type Acessos = {
    ultimo: {
        em: string;
        dispositivo: string | null;
        ip: string | null;
    } | null;
    dispositivos: {
        dispositivo: string;
        primeiro: string;
        ultimo: string;
        vezes: number;
    }[];
};

/** Último acesso e dispositivos usados pela conta (só o administrador geral recebe). */
export default function AcessosUsuario({
    acessos,
    userId,
}: {
    acessos: Acessos;
    userId: number;
}) {
    const { ultimo, dispositivos } = acessos;

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <MonitorSmartphone className="size-4 text-muted-foreground" />
                    Acessos
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                <p className="text-sm">
                    <span className="text-muted-foreground">
                        Último acesso:{' '}
                    </span>
                    {ultimo ? (
                        <>
                            {ultimo.em}
                            {ultimo.dispositivo && ` · ${ultimo.dispositivo}`}
                            {ultimo.ip && ` · ${ultimo.ip}`}
                        </>
                    ) : (
                        'nunca acessou'
                    )}
                </p>

                {dispositivos.length > 0 && (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Dispositivo</TableHead>
                                <TableHead>Primeiro login</TableHead>
                                <TableHead>Último login</TableHead>
                                <TableHead className="text-right">
                                    Logins
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {dispositivos.map((d) => (
                                <TableRow key={d.dispositivo + d.primeiro}>
                                    <TableCell>{d.dispositivo}</TableCell>
                                    <TableCell className="whitespace-nowrap">
                                        {d.primeiro}
                                    </TableCell>
                                    <TableCell className="whitespace-nowrap">
                                        {d.ultimo}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {d.vezes}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}

                <Link
                    href={logIndex({
                        query: {
                            escopo: 'plataforma',
                            usuario: userId,
                            acao: 'entrou',
                        },
                    })}
                    className="text-sm text-primary hover:underline"
                >
                    Ver os logins no log do sistema
                </Link>
            </CardContent>
        </Card>
    );
}
