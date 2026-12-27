my $old = <<'OLD';
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Checklist savepoint reached.
        upgrade_mod_savepoint(true, 2026122600
OLD
chop $old;
my $new = <<'NEW';
        $dbman->add_index($table, $index);

        // Checklist savepoint reached.
        upgrade_mod_savepoint(true, 2026122600
NEW
chop $new;
s/\Q$old\E/$new/ or die "U16 did not match";
