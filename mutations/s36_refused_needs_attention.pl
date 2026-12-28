my $old = <<'OLD';
            return 'refused';
OLD
chop $old;
my $new = <<'NEW';
            return '';
NEW
chop $new;
s/\Q$old\E/$new/ or die "S36 did not match";
